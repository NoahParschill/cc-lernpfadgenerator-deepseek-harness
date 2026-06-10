#!/usr/bin/env bash
# =============================================================================
# SDG Campus Lernpfadgenerator — Deployment-Script
# =============================================================================
# ZWEI WEGE ZUR NUTZUNG:
#
#   Weg A (Variablen oben eintragen, dann ausfuehren):
#       1. Trage deine Werte unten bei "KONFIGURATION" ein
#       2. bash deploy.sh
#
#   Weg B (interaktiv, Script fragt dich):
#       1. bash deploy.sh
#       2. Beantworte die Fragen
#
#   Das Script installiert nichts am System — es braucht nur Docker.
# =============================================================================
set -euo pipefail

# ─────────────────────────────────────────────────────────────────────────────
# KONFIGURATION — Hier deine Werte eintragen
# ─────────────────────────────────────────────────────────────────────────────
# Wenn du diese Werte leer laesst, fragt das Script interaktiv danach.

# API-Key von KIconnect NRW (https://chat.kiconnect.nrw/app → API Key Management)
CONFIG_MISTRAL_API_KEY="${CONFIG_MISTRAL_API_KEY:-}"

# Optional: KI-Modell (leer lassen fuer Standard "mistral-small-4-119b-2603")
CONFIG_CHAT_MODEL="${CONFIG_CHAT_MODEL:-}"

# Passwoerter (leer lassen fuer automatisch generierte)
CONFIG_POSTGRES_PASSWORD="${CONFIG_POSTGRES_PASSWORD:-}"
CONFIG_MARIADB_PASSWORD="${CONFIG_MARIADB_PASSWORD:-}"
CONFIG_MARIADB_ROOT_PASSWORD="${CONFIG_MARIADB_ROOT_PASSWORD:-}"

# Verzeichnis in dem das Projekt liegt (automatisch: dieses Verzeichnis)
PROJECT_DIR="${PROJECT_DIR:-$(cd "$(dirname "$0")" && pwd)}"

# ─────────────────────────────────────────────────────────────────────────────
# ENDE KONFIGURATION
# ─────────────────────────────────────────────────────────────────────────────

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
BOLD='\033[1m'
NC='\033[0m'

banner() {
    echo ""
    echo -e "${CYAN}${BOLD}╔══════════════════════════════════════════════════════════╗${NC}"
    echo -e "${CYAN}${BOLD}║     SDG Campus Lernpfadgenerator — Deployment           ║${NC}"
    echo -e "${CYAN}${BOLD}╚══════════════════════════════════════════════════════════╝${NC}"
    echo ""
}

step()  { echo -e "${GREEN}${BOLD}[SCHRITT]${NC} $*"; }
info()  { echo -e "${CYAN}[INFO]${NC}   $*"; }
warn()  { echo -e "${YELLOW}[WARN]${NC}   $*"; }
error() { echo -e "${RED}[FEHLER]${NC}  $*"; }

check_docker() {
    step "Pruefe Docker-Installation..."

    if command -v docker &>/dev/null; then
        info "Docker gefunden: $(docker --version)"
    else
        error "Docker ist nicht installiert."
        echo ""
        echo "  Bitte installiere Docker Desktop:"
        echo "    Windows: https://docs.docker.com/desktop/setup/install/windows-install/"
        echo "    Mac:     https://docs.docker.com/desktop/setup/install/mac-install/"
        echo "    Linux:   https://docs.docker.com/desktop/setup/install/linux-install/"
        echo ""
        echo "  Nach der Installation dieses Script erneut ausfuehren."
        exit 1
    fi

    # Check if Docker daemon is running
    if ! docker info &>/dev/null; then
        error "Docker laeuft nicht. Bitte Docker Desktop starten und erneut versuchen."
        exit 1
    fi

    # Detect docker compose variant
    if docker compose version &>/dev/null; then
        DOCKER_COMPOSE="docker compose"
        info "Docker Compose gefunden (Plugin)"
    elif command -v docker-compose &>/dev/null; then
        DOCKER_COMPOSE="docker-compose"
        info "Docker Compose gefunden (Standalone)"
    else
        error "Docker Compose nicht gefunden. Bitte Docker Desktop installieren/aktualisieren."
        exit 1
    fi
}

generate_password() {
    # Generiert ein sicheres Passwort (16 Zeichen)
    if command -v openssl &>/dev/null; then
        openssl rand -base64 12 2>/dev/null | tr -dc 'a-zA-Z0-9' | head -c16
    else
        cat /dev/urandom 2>/dev/null | tr -dc 'a-zA-Z0-9' | head -c16 || echo "sdg_password_$(date +%s)"
    fi
}

collect_config() {
    step "Konfiguration sammeln..."

    # API Key
    if [ -z "${CONFIG_MISTRAL_API_KEY:-}" ]; then
        echo ""
        echo -e "  ${BOLD}KIconnect API-Key${NC}"
        echo "  Zu finden unter: https://chat.kiconnect.nrw/app → API Key Management"
        echo "  Format: username:password"
        read -r -p "  API-Key eingeben: " CONFIG_MISTRAL_API_KEY
        echo ""
    fi

    if [ -z "${CONFIG_MISTRAL_API_KEY:-}" ] || [ "$CONFIG_MISTRAL_API_KEY" = "your-api-key-here" ]; then
        error "Kein API-Key angegeben. Ohne Key kann der Chatbot nicht funktionieren."
        echo "  Bitte einen gueltigen KIconnect-API-Key eintragen."
        exit 1
    fi

    # Model
    if [ -z "${CONFIG_CHAT_MODEL:-}" ]; then
        read -r -p "  KI-Modell (Enter fuer Standard 'mistral-small-4-119b-2603'): " CONFIG_CHAT_MODEL
    fi
    CONFIG_CHAT_MODEL="${CONFIG_CHAT_MODEL:-mistral-small-4-119b-2603}"

    # Passwords
    if [ -z "${CONFIG_POSTGRES_PASSWORD:-}" ]; then
        CONFIG_POSTGRES_PASSWORD="$(generate_password)"
        info "PostgreSQL-Passwort generiert."
    fi
    if [ -z "${CONFIG_MARIADB_PASSWORD:-}" ]; then
        CONFIG_MARIADB_PASSWORD="$(generate_password)"
        info "MariaDB-Passwort generiert."
    fi
    if [ -z "${CONFIG_MARIADB_ROOT_PASSWORD:-}" ]; then
        CONFIG_MARIADB_ROOT_PASSWORD="$(generate_password)"
        info "MariaDB-Root-Passwort generiert."
    fi
}

create_env_file() {
    step "Erstelle .env-Datei..."

    cat > "${PROJECT_DIR}/.env" << EOF
# SDG Campus Lernpfadgenerator — Automatisch generiert von deploy.sh
# Generiert am: $(date)

MISTRAL_API_KEY=${CONFIG_MISTRAL_API_KEY}
CHAT_MODEL=${CONFIG_CHAT_MODEL}

POSTGRES_PASSWORD=${CONFIG_POSTGRES_PASSWORD}
MARIADB_PASSWORD=${CONFIG_MARIADB_PASSWORD}
MARIADB_ROOT_PASSWORD=${CONFIG_MARIADB_ROOT_PASSWORD}

DATABASE_URL=postgresql://sdg_user:${CONFIG_POSTGRES_PASSWORD}@db:5432/sdg_campus

DB_POOL_MIN_SIZE=1
DB_POOL_MAX_SIZE=10
DB_CONNECT_TIMEOUT=5
DB_CONNECTION_RETRIES=3
EOF

    info ".env erstellt in ${PROJECT_DIR}/.env"
    chmod 600 "${PROJECT_DIR}/.env" 2>/dev/null || true
}

start_containers() {
    step "Starte Docker-Container (Bauen + Starten)..."

    cd "${PROJECT_DIR}"

    info "Stoppe eventuell laufende Container..."
    ${DOCKER_COMPOSE} down 2>/dev/null || true

    info "Baue und starte alle 4 Services..."
    ${DOCKER_COMPOSE} up -d --build

    echo ""
    info "Container gestartet. Warte auf vollstaendige Initialisierung..."
    echo "  (Das kann 1-2 Minuten dauern — Moodle muss sich einrichten)"
    echo ""

    # Warte auf Moodle (max 180 Sekunden)
    local max_wait=180
    local waited=0
    local moodle_ready=0
    local backend_ready=0

    while [ $waited -lt $max_wait ]; do
        # Check backend
        if [ $backend_ready -eq 0 ]; then
            if curl -sf http://localhost:5000/health >/dev/null 2>&1; then
                info "Backend ist bereit (Port 5000)"
                backend_ready=1
            fi
        fi

        # Check moodle
        if [ $moodle_ready -eq 0 ]; then
            if curl -sf -o /dev/null http://localhost:8080 2>&1; then
                info "Moodle ist bereit (Port 8080)"
                moodle_ready=1
            fi
        fi

        if [ $backend_ready -eq 1 ] && [ $moodle_ready -eq 1 ]; then
            break
        fi

        sleep 5
        waited=$((waited + 5))
        echo -n "."
    done
    echo ""

    if [ $moodle_ready -eq 0 ]; then
        warn "Moodle antwortet noch nicht. Zeige Logs:"
        ${DOCKER_COMPOSE} logs --tail=30 moodle
        echo ""
        warn "Falls Moodle 'Installation' im Log zeigt, ist das normal — warte noch 2-3 Minuten."
        warn "Oeffne danach http://localhost:8080 im Browser."
    fi
}

print_success() {
    echo ""
    echo -e "${GREEN}${BOLD}╔══════════════════════════════════════════════════════════╗${NC}"
    echo -e "${GREEN}${BOLD}║  DEPLOYMENT ERFOLGREICH!                                ║${NC}"
    echo -e "${GREEN}${BOLD}╚══════════════════════════════════════════════════════════╝${NC}"
    echo ""
    echo -e "  ${BOLD}Zugangs-URLs:${NC}"
    echo -e "  ┌─────────────────────────────────────────────────────┐"
    echo -e "  │  Chatbot (Haupt-UI):                                │"
    echo -e "  │  ${CYAN}http://localhost:8080/local/ai_system/index.php${NC}    │"
    echo -e "  ├─────────────────────────────────────────────────────┤"
    echo -e "  │  Moodle (Vollzugang):                               │"
    echo -e "  │  ${CYAN}http://localhost:8080${NC}                                │"
    echo -e "  ├─────────────────────────────────────────────────────┤"
    echo -e "  │  Backend-Health:                                    │"
    echo -e "  │  ${CYAN}http://localhost:5000/health${NC}                           │"
    echo -e "  └─────────────────────────────────────────────────────┘"
    echo ""
    echo -e "  ${BOLD}Befehle zur Verwaltung:${NC}"
    echo "    Container-Status:       cd ${PROJECT_DIR} && docker compose ps"
    echo "    Logs anzeigen:          cd ${PROJECT_DIR} && docker compose logs"
    echo "    Container stoppen:      cd ${PROJECT_DIR} && docker compose down"
    echo "    Container neustarten:   cd ${PROJECT_DIR} && docker compose restart"
    echo ""
    echo -e "  ${BOLD}Beim ERSTEN START muss Moodle installiert werden:${NC}"
    echo "    http://localhost:8080 im Browser oeffnen"
    echo "    → Installations-Assistent durchlaufen (Sprache: Deutsch)"
    echo "    → Datenbank: MariaDB (host: mariadb, user: moodleuser,"
    echo "      pass: <in .env>, db: moodle)"
    echo "    → Admin-Account anlegen"
    echo "    → Danach ist der Chatbot unter der oben genannten URL erreichbar"
    echo ""

    # Erinnere an Moodle-Installation
    echo -e "  ${YELLOW}${BOLD}WICHTIG:${NC}${YELLOW} Beim ersten Start muss Moodle einmalig"
    echo "  ueber den Browser installiert werden (s.o.). Das dauert ~5 Minuten."
    echo "  Bei Folge-Starts ist alles direkt verfuegbar.${NC}"
    echo ""
}

stop_containers_check() {
    # Fragt ob alte Container gestoppt werden sollen
    if ${DOCKER_COMPOSE} ps 2>/dev/null | grep -q "Up"; then
        warn "Es laufen bereits Container fuer dieses Projekt."
        read -r -p "  Stoppen und neu bauen? [J/n] " answer
        if [ "${answer,,}" = "n" ] || [ "${answer,,}" = "no" ]; then
            info "Behalte laufende Container bei."
            print_success
            exit 0
        fi
    fi
}

# =============================================================================
# HAUPTABLAUF
# =============================================================================

main() {
    banner
    check_docker
    collect_config
    create_env_file
    stop_containers_check
    start_containers
    print_success
}

main "$@"
