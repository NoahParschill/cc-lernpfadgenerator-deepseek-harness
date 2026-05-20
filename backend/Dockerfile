FROM python:3.11-slim

WORKDIR /app

# System-Abhängigkeiten für Datenbank-Treiber
RUN apt-get update && apt-get install -y \
    libpq-dev \
    gcc \
    && rm -rf /var/lib/apt/lists/*

# Python dependencies (cached layer, only invalidated when pyproject.toml changes)
COPY pyproject.toml /app/
RUN pip install --no-cache-dir \
    fastapi \
    uvicorn \
    pydantic \
    "psycopg[pool]" \
    python-dotenv \
    mcp \
    slowapi

# Quellcode kopieren [cite: 9]
COPY src/ /app/src/

# Arbeitsverzeichnis auf den Quellcode-Ordner setzen [cite: 9, 12]
WORKDIR /app/src

EXPOSE 5000

CMD ["python", "server.py"]