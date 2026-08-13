#!/bin/sh
# ─────────────────────────────────────────────────────────────────────
# Generiert selbstsignierte Dev-Zertifikate für lokale TLS-Tests.
# Nur für ENTWICKLUNG/Tests — niemals für Produktion verwenden!
# Ausgabe: deploy/certs/dev-cert.pem (Cert) + deploy/certs/dev-key.pem (Key)
#
# Nutzung:
#   ./deploy/gen_dev_certs.sh            # in deploy/ ablegen
#   TLS_CERT_FILE=.../dev-cert.pem TLS_KEY_FILE=.../dev-key.pem
# ─────────────────────────────────────────────────────────────────────
set -e

DIR="$(cd "$(dirname "$0")" && pwd)/certs"
mkdir -p "$DIR"

CERT="dev-cert.pem"
KEY="dev-key.pem"

echo "[gen_dev_certs] Generiere selbstsignierte Dev-Zertifikate nach $DIR ..."

# In das Zielverzeichnis wechseln: Windows-openssl versteht MSYS-Pfade (/c/...) nicht
cd "$DIR"

# MSYS_NO_PATHCONV=1 verhindert, dass Git-Bash /C=DE/... als Windows-Pfad umschreibt
MSYS_NO_PATHCONV=1 openssl req -x509 -newkey rsa:2048 -sha256 -days 365 -nodes \
    -keyout "$KEY" \
    -out "$CERT" \
    -subj "/C=DE/O=SDG-Campus Dev/CN=localhost" \
    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1"

cd - >/dev/null

echo "[gen_dev_certs] Fertig:"
echo "  Cert: $DIR/$CERT"
echo "  Key:  $DIR/$KEY"
echo ""
echo "Starte das Backend damit z. B. so:"
echo "  TLS_CERT_FILE=$DIR/$CERT TLS_KEY_FILE=$DIR/$KEY python backend/src/server.py"
echo "  # oder im Docker: -e TLS_CERT_FILE=/certs/dev-cert.pem -e TLS_KEY_FILE=/certs/dev-key.pem"
