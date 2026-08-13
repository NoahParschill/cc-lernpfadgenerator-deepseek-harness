#!/bin/sh
# ─────────────────────────────────────────────────────────────────────
# Entrypoint für das SDG-Campus Backend (FastAPI/uvicorn)
# Startet uvicorn mit oder ohne TLS, je nach Umgebungsvariablen:
#   TLS_CERT_FILE + TLS_KEY_FILE gesetzt  -> HTTPS (Live-Betrieb)
#   nicht gesetzt                          -> HTTP (lokal/Docker-Netz)
# Optional: PORT (Default 5000), HOST (Default 0.0.0.0)
# ─────────────────────────────────────────────────────────────────────
set -e

HOST="${HOST:-0.0.0.0}"
PORT="${PORT:-5000}"

if [ -n "$TLS_CERT_FILE" ] && [ -n "$TLS_KEY_FILE" ]; then
    echo "[entrypoint] TLS aktiviert: cert=$TLS_CERT_FILE key=$TLS_KEY_FILE"
    exec uvicorn server:app \
        --host "$HOST" \
        --port "$PORT" \
        --ssl-certfile "$TLS_CERT_FILE" \
        --ssl-keyfile "$TLS_KEY_FILE" \
        --proxy-headers \
        --forwarded-allow-ips '*'
else
    echo "[entrypoint] Kein TLS konfiguriert - HTTP-Modus (lokal/Docker)"
    exec uvicorn server:app \
        --host "$HOST" \
        --port "$PORT" \
        --proxy-headers \
        --forwarded-allow-ips '*'
fi
