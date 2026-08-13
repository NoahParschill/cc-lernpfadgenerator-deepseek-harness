@echo off
REM ─────────────────────────────────────────────────────────────────────
REM Generiert selbstsignierte Dev-Zertifikate fuer lokale TLS-Tests.
REM Nur fuer ENTWICKLUNG/Tests - niemals fuer Produktion verwenden!
REM Ausgabe: deploy\certs\dev-cert.pem + dev-key.pem
REM
REM Nutzung:  deploy\gen_dev_certs.bat
REM ─────────────────────────────────────────────────────────────────────
setlocal
set "DIR=%~dp0certs"
if not exist "%DIR%" mkdir "%DIR%"

echo [gen_dev_certs] Generiere selbstsignierte Dev-Zertifikate nach %DIR% ...

openssl req -x509 -newkey rsa:2048 -sha256 -days 365 -nodes ^
    -keyout "%DIR%\dev-key.pem" ^
    -out "%DIR%\dev-cert.pem" ^
    -subj "/C=DE/O=SDG-Campus Dev/CN=localhost" ^
    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1"

if errorlevel 1 (
    echo [FEHLER] openssl nicht gefunden oder fehlgeschlagen. Bitte OpenSSL installieren.
    exit /b 1
)

echo [gen_dev_certs] Fertig:
echo   Cert: %DIR%\dev-cert.pem
echo   Key:  %DIR%\dev-key.pem
echo.
echo Starte das Backend damit z. B. so:
echo   set TLS_CERT_FILE=%DIR%\dev-cert.pem
echo   set TLS_KEY_FILE=%DIR%\dev-key.pem
echo   python backend\src\server.py
endlocal
