@echo off
setlocal enabledelayedexpansion
title SDG Campus Lernpfadgenerator

REM =============================================================================
REM SDG Campus Lernpfadgenerator — Deployment-Script (Windows)
REM =============================================================================
REM
REM WAS DIESES SCRIPT MACHT:
REM   1. Prüft ob Docker installiert ist
REM   2. Fragt nach dem API-Key (oder liest ihn aus deploy_config.txt)
REM   3. Erstellt .env mit allen Einstellungen
REM   4. Startet die 4 Docker-Container
REM   5. Zeigt die Zugangs-URLs an
REM   6. Bleibt offen — Taste X zum Beenden + Docker stoppen
REM
REM MODELL: gpt-5.4-mini (KIconnect)
REM =============================================================================

set "PROJECT_DIR=%~dp0"
set "PROJECT_DIR=%PROJECT_DIR:~0,-1%"

echo.
echo ============================================================
echo   SDG Campus Lernpfadgenerator
echo   Modell: gpt-5.4-mini (KIconnect)
echo ============================================================
echo.

REM =============================================================================
REM SCHRITT 1: Docker pruefen
REM =============================================================================
echo [1/4] Docker pruefen...

docker --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [FEHLER] Docker nicht installiert.
    echo Bitte Docker Desktop installieren:
    echo   https://docs.docker.com/desktop/setup/install/windows-install/
    pause
    exit /b 1
)

docker info >nul 2>&1
if %errorlevel% neq 0 (
    echo [FEHLER] Docker laeuft nicht. Bitte Docker Desktop starten.
    pause
    exit /b 1
)
echo        Docker OK.

docker compose version >nul 2>&1
if %errorlevel% equ 0 (
    set "DOCKER_COMPOSE=docker compose"
) else (
    set "DOCKER_COMPOSE=docker-compose"
)

REM =============================================================================
REM SCHRITT 2: Konfiguration
REM =============================================================================
set "IS_FIRST_RUN=0"

if exist "%PROJECT_DIR%\.env" (
    echo [2/4] .env vorhanden — Konfiguration ueberspringen.
    goto :start_containers
)

echo [2/4] Konfiguration...

set "CONFIG_FILE=%PROJECT_DIR%\deploy_config.txt"
set "HAVE_CONFIG=0"

if exist "%CONFIG_FILE%" (
    echo        deploy_config.txt gelesen.
    for /f "usebackq tokens=1,2 delims==" %%a in ("%CONFIG_FILE%") do (
        if "%%a"=="API_KEY"              set "API_KEY=%%b"
        if "%%a"=="POSTGRES_PASSWORD"    set "POSTGRES_PASSWORD=%%b"
        if "%%a"=="MARIADB_PASSWORD"     set "MARIADB_PASSWORD=%%b"
        if "%%a"=="MARIADB_ROOT_PASSWORD" set "MARIADB_ROOT_PASSWORD=%%b"
        if "%%a"=="MOODLE_ADMIN_PASS"    set "MOODLE_ADMIN_PASS=%%b"
    )
    set "HAVE_CONFIG=1"
)

if "%HAVE_CONFIG%"=="0" (
    echo.
    echo   +----------------------------------------------------------+
    echo   ^|  KIconnect API-Key benoetigt                             ^|
    echo   ^|  https://chat.kiconnect.nrw/app                         ^|
    echo   ^|  - Login - API Key Management - Key kopieren             ^|
    echo   ^|  Format: username:password                               ^|
    echo   +----------------------------------------------------------+
    echo.
    set /p API_KEY="  API-Key: "
)

if "%API_KEY%"=="" (
    echo [FEHLER] Kein API-Key angegeben.
    pause
    exit /b 1
)

REM Defaults
if "%POSTGRES_PASSWORD%"==""      set "POSTGRES_PASSWORD=sdg_password"
if "%MARIADB_PASSWORD%"==""       set "MARIADB_PASSWORD=moodle_password"
if "%MARIADB_ROOT_PASSWORD%"==""  set "MARIADB_ROOT_PASSWORD=moodle_root_password"
if "%MOODLE_ADMIN_PASS%"==""      set "MOODLE_ADMIN_PASS=Admin1234"

echo        Konfiguration OK.

REM =============================================================================
REM SCHRITT 3: .env erstellen
REM =============================================================================
echo [3/4] .env-Datei erstellen...

(
echo # SDG Campus Lernpfadgenerator — gpt-5.4-mini
echo # Generiert: %DATE% %TIME%
echo API_KEY=!API_KEY!
echo CHAT_MODEL=gpt-5.4-mini
echo POSTGRES_PASSWORD=!POSTGRES_PASSWORD!
echo MARIADB_PASSWORD=!MARIADB_PASSWORD!
echo MARIADB_ROOT_PASSWORD=!MARIADB_ROOT_PASSWORD!
echo MOODLE_ADMIN_PASS=!MOODLE_ADMIN_PASS!
echo BACKEND_SECRET=sdg_campus_backend_2026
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
echo [4/4] Docker-Container starten...

cd /d "%PROJECT_DIR%"

%DOCKER_COMPOSE% ps 2>nul | findstr "Up" >nul
if %errorlevel% equ 0 (
    echo        Container laufen bereits.
    goto :show_urls
)

if "%IS_FIRST_RUN%"=="1" (
    echo        Erst-Start: Baue und starte Services...
    echo        (Moodle-Image ~400 MB — Erstmaliger Download kann dauern)
    %DOCKER_COMPOSE% up -d --build
) else (
    echo        Starte bestehende Container...
    %DOCKER_COMPOSE% up -d
)

if %errorlevel% neq 0 (
    echo [FEHLER] Docker Compose Fehler.
    pause
    exit /b 1
)

echo        Warte auf Backend...
set "WAITED=0"
:health_loop
curl -sf http://localhost:5000/health >nul 2>&1
if %errorlevel% equ 0 (
    echo        Backend bereit.
    goto :moodle_setup
)
ping -n 3 127.0.0.1 >nul
set /a WAITED+=2
if %WAITED% LSS 60 goto :health_loop
echo        Backend nicht erreichbar — startet evtl. noch.

:moodle_setup
echo        Moodle-Installation pruefen...

%DOCKER_COMPOSE% exec -T moodle test -f /var/www/html/config.php 2>nul
if %errorlevel% equ 0 goto :show_urls

if not "%IS_FIRST_RUN%"=="1" goto :show_urls

echo        Installiere Moodle (2-3 Minuten)...
%DOCKER_COMPOSE% exec -T moodle php admin/cli/install.php --dbtype=mariadb --dbhost=mariadb --dbname=moodle --dbuser=moodleuser --dbpass=!MARIADB_PASSWORD! --wwwroot=http://localhost:8080 --dataroot=/var/www/moodledata --fullname=SDG_Campus --shortname=sdgcampus --adminuser=admin --adminpass=!MOODLE_ADMIN_PASS! --adminemail=admin@sdg-campus.local --lang=de --agree-license --non-interactive >nul 2>&1

if %errorlevel% neq 0 (
    echo        Moodle-Installation fehlgeschlagen.
    echo        Bitte manuell: http://localhost:8080
    echo        admin / !MOODLE_ADMIN_PASS!
) else (
    echo        Moodle erfolgreich installiert.
    REM config.php permissions fixen (Apache braucht Leserechte)
    %DOCKER_COMPOSE% exec -T moodle chmod 644 /var/www/html/config.php 2>nul
)

REM =============================================================================
REM START: URLs anzeigen + Taste X zum Beenden
REM =============================================================================
:show_urls
cls
echo.
echo ============================================================
echo   SDG Campus Lernpfadgenerator — L A E U F T
echo   Modell: gpt-5.4-mini
echo ============================================================
echo.
echo   Oeffne im Browser:
echo.
echo     Chatbot:
echo     —^>  http://localhost:8080/local/ai_system/index.php
echo.
echo     Moodle:
echo     —^>  http://localhost:8080
echo     Login: admin / !MOODLE_ADMIN_PASS!
echo.
echo ============================================================
echo.
echo   Taste [X] druecken zum Beenden (Docker stoppen).
echo   Beliebig andere Taste zum Aktualisieren.
echo.

choice /c xabcdefghijklmnopqrstuvwyz0123456789 /n /m "  —> " >nul 2>&1
if errorlevel 1 if not errorlevel 2 goto :shutdown
if errorlevel 2 if not errorlevel 3 goto :show_urls
rem ... alle anderen Zeichen → Seite aktualisieren
goto :show_urls

:shutdown
echo.
echo   Docker-Container werden gestoppt...
cd /d "%PROJECT_DIR%"
%DOCKER_COMPOSE% down 2>nul
echo.
echo   Fertig. Fenster schliesst in 3 Sekunden.
timeout /t 3 >nul
exit /b 0
