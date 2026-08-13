# TLS & Live-Deployment

Dieses Dokument beschreibt, wie das Backend die Anforderungen an TLS und
Sicherheit erfüllt — sowohl im Lokalbetrieb (HTTP) als auch im Live-Betrieb
(HTTPS).

## Übersicht

| Betrieb | Transport | TLS | Zertifikat |
|---------|-----------|-----|------------|
| Lokal / Docker-Netz | HTTP auf Port 5000 | — | keins nötig |
| Live (direkt im Backend) | HTTPS auf Port 5000 | TLS 1.2+ | `TLS_CERT_FILE`/`TLS_KEY_FILE` |
| Live (empfohlen: Reverse Proxy) | HTTPS auf Port 443 | TLS 1.2+ | nginx + Let's Encrypt |

Die Entscheidung fällt über Umgebungsvariablen — derselbe Code läuft in
beiden Modi.

## Lokal (Standard, unverändert)

```bash
docker compose up -d --build
# Backend: http://localhost:5000/health (kein TLS nötig im Docker-Netz)
```

## TLS direkt im Backend (ohne Reverse Proxy)

```bash
# Dev-Zertifikate erzeugen (nur für Tests!)
./deploy/gen_dev_certs.sh          # Linux/Mac
deploy\gen_dev_certs.bat           # Windows

# Backend mit TLS starten
TLS_CERT_FILE=deploy/certs/dev-cert.pem \
TLS_KEY_FILE=deploy/certs/dev-key.pem \
python backend/src/server.py
```

Im Docker-Container entsprechend die Env-Variablen setzen (siehe
`entrypoint.sh` — uvicorn startet dann mit `--ssl-certfile/--ssl-keyfile`).

## Live-Betrieb mit Reverse Proxy (empfohlen)

Standard-Architektur: nginx terminiert TLS, das Backend bleibt intern auf HTTP.

### 1. Zertifikate

Echte Zertifikate (z. B. Let's Encrypt via certbot) nach
`deploy/certs/` ablegen:

```
deploy/certs/fullchain.pem
deploy/certs/privkey.pem
```

Zertifikats-Erneuerung (Let's Encrypt: 90 Tage Laufzeit):
```bash
certbot renew                       # erneuert /etc/letsencrypt/live/<domain>/*
cp /etc/letsencrypt/live/<domain>/fullchain.pem deploy/certs/
cp /etc/letsencrypt/live/<domain>/privkey.pem  deploy/certs/
docker compose -f docker-compose.yml -f docker-compose.prod.yml restart proxy
```
Tipp: `certbot renew` läuft üblicherweise als Cron/Timer; die Kopier-
Schritte lassen sich als `--deploy-hook` in der certbot-Config
(`/etc/letsencrypt/renewal/<domain>.conf`) automatisieren.

### 2. Netzwerk vorbereiten

`docker-compose.prod.yml` referenziert das Docker-Netzwerk als
`external` — es muss also einmalig angelegt werden (auf einem frischen
Server existiert es nicht automatisch):

```bash
docker network create cc-lernpfadgenerator_ai_system_net
```

### 3. Starten

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```

### 4. Erreichbarkeit

```
https://<ihre-domain>/health
https://<ihre-domain>/execute
```

### 5. Moodle-Plugin anbinden

Im Moodle-Plugin die Backend-URL auf die HTTPS-Adresse umstellen
(per Env `AI_BACKEND_URL` im moodle-Container — wird von
`docker-compose.yml` durchgereicht):

```bash
AI_BACKEND_URL=https://<ihre-domain>/execute
```

Das Plugin verifiziert das Zertifikat standardmäßig strikt. Nur für lokale
Tests mit selbstsignierten Zertifikaten (niemals in Produktion):

```bash
AI_CURL_SSL_VERIFY=0
```

## Security-Header

Das Backend setzt auf allen Antworten:

| Header | Wert |
|--------|------|
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` (nur bei HTTPS) |
| `X-Content-Type-Options` | `nosniff` |
| `X-Frame-Options` | `DENY` |
| `Referrer-Policy` | `no-referrer` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` |
| `Cache-Control` | `no-store` |

Der nginx-Proxy (docker-compose.prod.yml) setzt dieselben Header zusätzlich.

## Weitere Konfiguration

| Variable | Default | Bedeutung |
|----------|---------|-----------|
| `RATE_LIMIT_PER_MINUTE` | 30 | Tool-Aufrufe pro Minute pro Client-IP |
| `HEALTH_RATE_LIMIT_PER_MINUTE` | 10 | Health-Checks pro Minute |
| `FORCE_HSTS` | 0 | HSTS auch über HTTP senden (nur Tests) |
| `BACKEND_SECRET` | — | Shared Secret (X-Backend-Secret-Header) |

## Verifikation

```bash
# HTTP-Modus
curl http://localhost:5000/health

# HTTPS-Modus (Dev-Zertifikat)
curl -k https://localhost:5000/health

# Header prüfen
curl -sI https://localhost:5000/health
```

## Sicherheitshinweise

- `AI_CURL_SSL_VERIFY=0` und `FORCE_HSTS=1` sind **ausschließlich für
  lokale Tests** gedacht und werden beim Aktivieren geloggt.
- Selbstsignierte Zertifikate niemals in Produktion verwenden.
- Der Rate-Limiter zählt pro Client-IP; im Live-Betrieb kommen alle
  Requests vom Moodle-Server (eine IP) — das Limit ggf. an das erwartete
  Nutzeraufkommen anpassen.
