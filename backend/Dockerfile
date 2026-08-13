FROM python:3.11-slim

WORKDIR /app

RUN apt-get update && apt-get install -y \
    libpq-dev \
    fonts-dejavu \
    libcairo2 \
    libpango-1.0-0 \
    libpangocairo-1.0-0 \
    && rm -rf /var/lib/apt/lists/*

COPY pyproject.toml .
COPY src/ src/
COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

RUN pip install --no-cache-dir -e .

EXPOSE 5000

# TLS optional via env (TLS_CERT_FILE/TLS_KEY_FILE) — sonst HTTP für lokale Entwicklung
ENTRYPOINT ["/entrypoint.sh"]
