<?php
// backend_config.php — Zentrale Auflösung der Backend-URL für alle
// Proxys im Plugin (tool_proxy, sse_endpoint, diagram_proxy, download_plan).
//
// Priorität:
//   1. define('AI_BACKEND_URL')   (z. B. in config.php)
//   2. Env AI_BACKEND_URL         (docker-compose / Webserver-Konfig)
//   3. Default: http://backend:5000 (lokales Docker-Netz)
//
// Der Wert darf mit oder ohne '/execute' angegeben werden — die Funktion
// normalisiert und hängt den gewünschten Pfad an.

if (!function_exists('ai_backend_url')) {
    function ai_backend_url($path = '/execute') {
        $base = defined('AI_BACKEND_URL')
            ? AI_BACKEND_URL
            : (getenv('AI_BACKEND_URL') ?: 'http://backend:5000/execute');
        // Bekanntes /execute-Suffix und trailing slash entfernen, dann Pfad sauber anhängen
        $base = preg_replace('#/execute/?$#', '', $base);
        return rtrim($base, '/') . $path;
    }
}
