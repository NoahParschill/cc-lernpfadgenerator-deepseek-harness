@echo off
setlocal enabledelayedexpansion
title SDG Campus Lernpfadgenerator — Deployment

REM =============================================================================
REM SDG Campus Lernpfadgenerator — Deployment-Script (Windows)
REM =============================================================================
REM
REM WAS DIESES SCRIPT MACHT:
REM   1. Prueft ob Docker installiert ist
REM   2. Fragt nach dem KIconnect API-Key (oder liest ihn aus deploy_config.txt)
REM   3. Erstellt .env mit allen Einstellungen
REM   4. Startet die 4 Docker-Container
REM   5. Zeigt die Zugangs-URLs an
REM
REM DAUER: Beim ersten Mal 5-10 Minuten, danach ~30 Sekunden.
REM =============================================================================

set "PROJECT_DIR=%~dp0"
set "PROJECT_DIR=%PROJECT_DIR:~0,-1%"

echo.
echo ============================================================
echo   SDG Campus Lernpfadgenerator — Deployment (Windows)
echo ============================================================
echo.

REM =============================================================================
REM SCHRITT 1: Docker pruefen
REM =============================================================================
echo [SCHRITT 1/4] Docker-Installation pruefen...

docker --version >nul 2>&1
if %errorlevel% neq 0 (
    echo.
    echo [FEHLER] Docker ist nicht installiert oder nicht im PATH.
    echo.
    echo Bitte installiere Docker Desktop:
    echo   https://docs.docker.com/desktop/setup/install/windows-install/
    echo.
    echo Nach der Installation dieses Script erneut per Doppelklick starten.
    echo.
    pause
    exit /b 1
)

docker info >nul 2>&1
if %errorlevel% neq 0 (
    echo.
    echo [FEHLER] Docker Desktop laeuft nicht.
    echo Bitte Docker Desktop starten (Startmenue - Docker Desktop^)
    echo und dieses Script danach erneut ausfuehren.
    echo.
    pause
    exit /b 1
)

echo        Docker laeuft.

REM Compose-Variante erkennen
docker compose version >nul 2>&1
if %errorlevel% equ 0 (
    set "DOCKER_COMPOSE=docker compose"
) else (
    docker-compose --version >nul 2>&1
    if %errorlevel% equ 0 (
        set "DOCKER_COMPOSE=docker-compose"
    ) else (
        echo [FEHLER] Docker Compose nicht gefunden.
        pause
        exit /b 1
    )
)

REM =============================================================================
REM SCHRITT 2: Konfiguration (NUR beim ersten Start)
REM =============================================================================
set "IS_FIRST_RUN=0"

if exist "%PROJECT_DIR%\.env" (
    echo.
    echo [SCHRITT 2/4] .env gefunden — ueberspringe Konfiguration.
    goto :start_containers
)

echo.
echo [SCHRITT 2/4] Konfiguration...

REM Pruefe ob deploy_config.txt existiert (einfacheres Editieren)
set "CONFIG_FILE=%PROJECT_DIR%\deploy_config.txt"
set "HAVE_CONFIG=0"

if exist "%CONFIG_FILE%" (
    echo        deploy_config.txt gefunden — lese Werte aus.
    for /f "usebackq tokens=1,2 delims==" %%a in ("%CONFIG_FILE%") do (
        if "%%a"=="MISTRAL_API_KEY" set "MISTRAL_API_KEY=%%b"
        if "%%a"=="CHAT_MODEL" set "CHAT_MODEL=%%b"
        if "%%a"=="POSTGRES_PASSWORD" set "POSTGRES_PASSWORD=%%b"
        if "%%a"=="MARIADB_PASSWORD" set "MARIADB_PASSWORD=%%b"
        if "%%a"=="MARIADB_ROOT_PASSWORD" set "MARIADB_ROOT_PASSWORD=%%b"
    )
    set "HAVE_CONFIG=1"
)

REM API-Key abfragen falls nicht konfiguriert
if "%HAVE_CONFIG%"=="0" (
    echo.
    echo   +----------------------------------------------------------+
    echo   ^|  KIconnect API-Key benoetigt                             ^|
    echo   ^|  Zu finden: https://chat.kiconnect.nrw/app               ^|
    echo   ^|  - Login - API Key Management - Key kopieren             ^|
    echo   ^|  Format: username:password                               ^|
    echo   +----------------------------------------------------------+
    echo.
    set /p MISTRAL_API_KEY="  API-Key: "
)

if "%MISTRAL_API_KEY%"=="" (
    echo [FEHLER] Kein API-Key angegeben. Abbruch.
    pause
    exit /b 1
)

REM Restliche Defaults
if "%CHAT_MODEL%"==""       set "CHAT_MODEL=mistral-small-4-119b-2603"
if "%POSTGRES_PASSWORD%"==""      set "POSTGRES_PASSWORD=sdg_password"
if "%MARIADB_PASSWORD%"==""       set "MARIADB_PASSWORD=moodle_password"
if "%MARIADB_ROOT_PASSWORD%"==""  set "MARIADB_ROOT_PASSWORD=moodle_root_password"

echo        Konfiguration vollstaendig.

REM =============================================================================
REM SCHRITT 3: .env erstellen
REM =============================================================================
echo.
echo [SCHRITT 3/4] .env-Datei erstellen...

(
echo # SDG Campus Lernpfadgenerator
echo # Generiert am: %DATE% %TIME%
echo MISTRAL_API_KEY=!MISTRAL_API_KEY!
echo CHAT_MODEL=!CHAT_MODEL!
echo POSTGRES_PASSWORD=!POSTGRES_PASSWORD!
echo MARIADB_PASSWORD=!MARIADB_PASSWORD!
echo MARIADB_ROOT_PASSWORD=!MARIADB_ROOT_PASSWORD!
echo DATABASE_URL=postgresql://sdg_user:!POSTGRES_PASSWORD!@db:5432/sdg_campus
echo DB_POOL_MIN_SIZE=1
echo DB_POOL_MAX_SIZE=10
echo DB_CONNECT_TIMEOUT=5
echo DB_CONNECTION_RETRIES=3
) > "%PROJECT_DIR%\.env"

echo        .env erstellt.
set "IS_FIRST_RUN=1"

REM =============================================================================
REM SCHRITT 4: Container starten
REM =============================================================================
:start_containers
echo.
echo [SCHRITT 4/4] Docker-Container...

cd /d "%PROJECT_DIR%"

REM Pruefe ob Container bereits laufen
%DOCKER_COMPOSE% ps 2>nul | findstr "Up" >nul
if %errorlevel% equ 0 (
    echo        Container laufen bereits.
    goto :show_urls
)

if "%IS_FIRST_RUN%"=="1" (
    echo        Erst-Start: Baue und starte Services...
    echo        (Moodle-Image ~400 MB — Erst-Download kann dauern^)
    echo.
    %DOCKER_COMPOSE% up -d --build
) else (
    echo        Starte bestehende Container...
    echo.
    %DOCKER_COMPOSE% up -d
)

if %errorlevel% neq 0 (
    echo.
    echo [FEHLER] Docker Compose konnte nicht gestartet werden.
    echo Fehlerausgabe oben pruefen.
    echo.
    pause
    exit /b 1
)

echo.
echo        Warte auf Backend...

REM Health-Check: bis 60s warten, ping als delay
set "WAITED=0"
:health_loop
curl -sf http://localhost:5000/health >nul 2>&1
if %errorlevel% equ 0 (
    echo        Backend ist bereit.
    goto :show_urls
)
ping -n 3 127.0.0.1 >nul
set /a WAITED+=2
if %WAITED% LSS 60 goto :health_loop
echo        Backend startet noch (kann 1-2 Minuten dauern^).

REM =============================================================================
REM FERTIG
REM =============================================================================
:show_urls
echo.
echo ============================================================
echo   ALLES BEREIT!
echo ============================================================
echo.
echo   Oeffne im Browser:
echo.
echo     Chatbot:
echo     http://localhost:8080/local/ai_system/index.php
echo.
echo     Moodle (fuer Admin):
echo     http://localhost:8080
echo.
echo   +----------------------------------------------------------+
echo   ^|  BEIM ERSTEN START: Moodle-Installation noetig!          ^|
echo   ^|  1. http://localhost:8080 oeffnen                        ^|
echo   ^|  2. Sprache waehlen (Deutsch)                            ^|
echo   ^|  3. Datenbank:                                           ^|
echo   ^|     Host:     mariadb                                    ^|
echo   ^|     Benutzer: moodleuser                                 ^|
echo   ^|     Passwort: (in .env-Datei nachsehen)                  ^|
echo   ^|     DB-Name:  moodle                                     ^|
echo   ^|  4. Admin-Account anlegen                                ^|
echo   ^|  5. Fertig — Chatbot ist danach erreichbar               ^|
echo   +----------------------------------------------------------+
echo.
echo   Bei Problemen: Docker Desktop - Containers - Logs anzeigen
echo.

if "%IS_FIRST_RUN%"=="1" (
    pause
)
