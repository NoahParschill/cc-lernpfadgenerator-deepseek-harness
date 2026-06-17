#!/bin/bash
# cc-lernpfadgenerator Start-Script
#
# Voraussetzung: MISTRAL_API_KEY muss im Shell-Environment exportiert sein.
#   echo 'export MISTRAL_API_KEY=...' >> ~/.bashrc && source ~/.bashrc
#   Grund: Docker Compose .env-Parsing verschluckt das "=" bei Base64-Keys.
#
# Oder einfach: source ~/.bashrc bevor du dieses Script ausführst.

cd "$(dirname "$0")"

echo "==> cc-lernpfadgenerator wird gestartet..."
echo "    Moodle:  http://localhost:8080/local/ai_system/"
echo "    Backend: http://localhost:5000/health"

docker.exe compose up -d "$@"

echo ""
echo "==> Fertig."
echo "    Chat:  http://localhost:8080/local/ai_system/"
echo "    Health: http://localhost:5000/health"
