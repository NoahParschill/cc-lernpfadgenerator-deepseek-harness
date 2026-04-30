FROM python:3.11-slim

WORKDIR /app

# System-Abhängigkeiten für Datenbanktreiber
RUN apt-get update && apt-get install -y libpq-dev gcc

# Kopiere zuerst die Abhängigkeiten (für besseres Docker-Caching)
COPY pyproject.toml .

# Installiere die Pakete (wir nutzen pip, das moderne pyproject.toml lesen kann)
RUN pip install --no-cache-dir .

# Kopiere den restlichen Code
COPY . .

# Befehl zum Starten des MCP Servers (wird später angepasst, je nachdem wie wir hosten)
CMD ["python", "-m", "src.server"]