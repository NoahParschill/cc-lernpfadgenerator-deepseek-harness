# Plan: Echtes SSE-Streaming von der ki.connect API

**Issue-ID:** #4
**Status:** Geplant
**Priorität:** Hoch
**Aufwand:** ~4-6h

## Problem

Aktuell ruft `send_to_ai_stream()` die blockierende `send_to_ai()` auf,
wartet die komplette KI-Antwort inkl. Tool-Calling-Loops ab (~5–15s),
und spielt das Ergebnis dann Wort für Wort mit `usleep(20000)` aus.

**Effekt:** Der User sieht erst nach 5–15s das erste Zeichen — obwohl
die ki.connect API `stream: true` unterstützt und Token in ~1s liefern
könnte.

## Ziel

Die ki.connect API mit `stream: true` anbinden, sodass Token
**unmittelbar** beim Eintreffen an den Browser weitergeleitet werden.
Tool-Calls unterbrechen den Stream kurz, werden ausgeführt, dann läuft
der Stream weiter.

## Architektur

```mermaid
sequenceDiagram
    Browser->>+PHP: GET sse_endpoint.php?message=...
    PHP->>+ki.connect: POST /chat/completions (stream: true)
    loop Pro Token
        ki.connect-->>PHP: data: {"choices":[{"delta":{"content":"..."}}]}
        PHP-->>Browser: data: {"content":"..."}
    end
    Note over PHP: Puffer erkennt [TOOL_CALLS]
    PHP->>+Backend: POST /execute (Tool ausführen)
    Backend-->>-PHP: Tool-Ergebnis
    PHP->>+ki.connect: POST /chat/completions (stream: true, mit Tool-Result)
    loop Pro Token
        ki.connect-->>PHP: data: delta.content
        PHP-->>Browser: data: {"content":"..."}
    end
    PHP-->>Browser: data: [DONE]
```

## Umsetzung

### 1. Neue Methode: `stream_from_api()`

Eine neue Methode in `api_client.php`, die:

- Einen HTTP-POST mit `stream: true` an ki.connect sendet
- Per `CURLOPT_WRITEFUNCTION` jedes SSE-Event verarbeitet
- OpenAI-Streaming-Format parsed: `choices[0].delta.content`
- Einen Callback aufruft für jeden Token (z.B. `function($token)`)

**Signatur:**
```php
private function stream_from_api(
    array $messages,
    callable $onToken,    // Wird für jeden Content-Token aufgerufen
    int &$toolBuffer = '' // Referenz auf Puffer zur [TOOL_CALLS]-Erkennung
): string  // Gibt den vollständigen Text zurück (für History)
```

**Intern:**
```php
$ch = curl_init($this->baseUrl . '/chat/completions');
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'model' => $this->modelName,
    'messages' => $messages,
    'stream' => true,
    'temperature' => 0.0
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $this->apiKey
]);

$fullText = '';
curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($ch, $data) use ($onToken, &$toolBuffer, &$fullText) {
    // SSE-Event parsen
    foreach (explode("\n", $data) as $line) {
        if (strpos($line, 'data: ') !== 0) continue;
        $payload = substr($line, 6);
        if ($payload === '[DONE]') return strlen($data);
        
        $json = json_decode($payload, true);
        $content = $json['choices'][0]['delta']['content'] ?? '';
        if ($content === '') return strlen($data);
        
        $fullText .= $content;
        $toolBuffer .= $content;
        $onToken($content); // An Browser senden
    }
    return strlen($data);
});
curl_exec($ch);
return $fullText;
```

### 2. Neue Methode: `send_to_ai_stream_real()`

Ersetzt `send_to_ai_stream()`:

```php
public function send_to_ai_stream_real($message, $session_id = 'default') {
    $this->init_session($session_id);
    $this->add_to_history($session_id, 'user', $message);
    
    $messages = [
        ['role' => 'system', 'content' => $this->get_system_prompt()],
        ...$this->get_history($session_id)
    ];
    
    $fullResponse = '';
    
    do {
        $toolBuffer = '';
        $responseText = '';
        
        $onToken = function($token) {
            echo "data: " . json_encode(['content' => $token]) . "\n\n";
            if (ob_get_level()) ob_flush();
            flush();
        };
        
        // Stream von ki.connect
        $responseText = $this->stream_from_api($messages, $onToken, $toolBuffer);
        $fullResponse .= $responseText;
        
        // [TOOL_CALLS] im vollen Text erkennen
        if (preg_match_all('/\[TOOL_CALLS\](\w+)\{([^}]*)\}/', $responseText, $matches)) {
            $messages[] = ['role' => 'assistant', 'content' => $responseText];
            foreach ($matches[0] as $i => $fullMatch) {
                // Tool ausführen
                $funcName = $matches[1][$i];
                $jsonArgs = trim($matches[2][$i]);
                $args = !empty($jsonArgs) 
                    ? json_decode("{" . $jsonArgs . "}", true) ?? [] 
                    : [];
                $toolResult = $this->call_python_backend($funcName, $args);
                $toolJson = json_encode($toolResult);
                
                // Tool-Status an Browser
                echo "data: " . json_encode(['tool' => $funcName, 'status' => 'done']) . "\n\n";
                if (ob_get_level()) ob_flush();
                flush();
                
                // Tool-Ergebnis kürzen wenn nötig
                if (strlen($toolJson) > 2000) {
                    $summary = $toolResult['message'] ?? $toolResult['filename'] ?? 'Tool ausgeführt';
                    $toolJson = json_encode(['info' => $summary, 'download_url' => $toolResult['download_url'] ?? '']);
                }
                $messages[] = ['role' => 'user', 'content' => "## Tool-Ergebnis: $funcName\n$toolJson"];
            }
        } else {
            break; // Keine Tool-Calls → fertig
        }
    } while (true); // Max-Loop via counter
    
    $this->add_to_history($session_id, 'assistant', $fullResponse);
    $this->trim_history($session_id);
    
    echo "data: [DONE]\n\n";
    if (ob_get_level()) ob_flush();
    flush();
    
    return $fullResponse;
}
```

### 3. Frontend-Anpassungen (`index.php`)

Das Frontend erwartet aktuell nur Wort-für-Wort-Content-Events.
Optional: Tool-Status visualisieren.

```javascript
activeStream.onmessage = function(e) {
    var data = e.data;
    if (data === '[DONE]') {
        activeStream.close();
        finalizeResponse();
        return;
    }
    try {
        var obj = JSON.parse(data);
        if (obj.tool) {
            // Tool-Status anzeigen (z.B. "🔧 Suche Module...")
            showToolStatus(obj.tool, obj.status);
        } else if (obj.content) {
            appendContent(obj.content);
        }
    } catch(e) {
        // Ignorieren
    }
};
```

### 4. API-Key-Fix

Gleich mitfixen: Zeile 321 in `api_client.php`:
```php
// ALT (broken):
'Authorization: Bearer *** . $this->apiKey'
// NEU:
'Authorization: Bearer ' . $this->apiKey,
```

## Dateien die geändert werden

| Datei | Änderung |
|-------|----------|
| `frontend/moodle_plugin/local/ai_system/api_client.php` | Neue `stream_from_api()`, neue `send_to_ai_stream_real()`, API-Key-Fix |
| `frontend/moodle_plugin/local/ai_system/sse_endpoint.php` | Ruft `send_to_ai_stream_real()` statt `send_to_ai_stream()` auf |
| `frontend/moodle_plugin/local/ai_system/index.php` | Optional: Tool-Status-Visualisierung im JS |
| `frontend/moodle_plugin/local/ai_system/chatbot_api.php` | Analoger Fix für Moodle-WS-Pfad (optional) |

## Erwarteter Effekt

- **Vorher:** 5–15s Wartezeit → dann Wort-für-Wort (20ms künstlich)
- **Nachher:** 1–2s bis erstes Token → dann fließender Stream
- Tool-Calls: kurze Unterbrechung (~200ms), dann Stream geht weiter
- Bei reinen Text-Antworten (keine Tools): **nahezu sofortiger Antwortbeginn**

## Risiken

1. **CURLOPT_WRITEFUNCTION** wird mehrfach pro Chunk aufgerufen →
   muss SSE-Boundaries korrekt parsen (Puffer für partial lines)
2. **Tool-Call-Erkennung** bei unvollständigen Chunks → Puffer-Ansatz
   nötig (erkennen erst wenn `}` geschlossen ist)
3. **Frontend-Kompatibilität:** Das EventSource-Format ändert sich
   nicht — weiterhin `data: {"content":"..."}` — nur schneller
4. **Timeout:** Lange Tool-Calling-Loops (>30s) könnten den
   Streaming-Timeout des Servers auslösen

## Test-Plan

1. Einfache Frage (keine Tools): "Hallo" → sofortige Token-Ausgabe
2. Frage mit einem Tool: "Zeige SDG 7" → Stream startet sofort,
   kurz unterbrochen für Tool, dann weiter
3. Frage mit mehreren Tools: "Erstelle Lernplan für Zertifikat 1"
   → mehrere Tool-Unterbrechungen
4. Lange Antwort: Stream läuft ohne Aussetzer durch
5. Fehlerfall: KI-API nicht erreichbar → Fehlermeldung im SSE
