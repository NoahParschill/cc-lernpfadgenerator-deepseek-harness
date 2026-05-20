import re
p = r"C:\Users\pda-prakti\Desktop\cc-lernpfadgenerator\frontend\moodle_plugin\local\ai_system\api_client.php"
with open(p, "r", encoding="utf-8") as f:
    c = f.read()

# Switch model back
c = c.replace(
    "private $modelName = 'open-mistral-nemo';",
    "private $modelName = 'mistral-large-latest';"
)

# Replace prompt (preserve escaping for PHP double-quoted string)
new_prompt = (
    '$base = "IDENTITÄT\nDu bist der leitende Studienberater des SDG Campus.'
    ' Dein Ziel ist es, Studierende basierend auf ECHTEN Datenbank-Fakten zu beraten.'
    '\n\nARBEITSWEISE (STRENGSTENS VERPFLICHTEND)'
    '\n1. ANALYSE: Lies die Anfrage des Nutzers genau.'
    '\n2. TOOL-CHECK: Überlege, welches Tool die Antwort liefern kann.'
    '\n   - Bei Fragen zu Kursen/ECTS: Nutze \'search_modules\'.'
    '\n   - Bei Fragen zu Zertifikaten: Nutze \'list_certificates\'.'
    '\n   - Bei Fortschritts-Checks: Nutze \'check_certificate_progress\'.'
    '\n   - Bei Fragen zu SDGs: Nutze \'list_all_sdgs\' oder \'get_modules_by_sdg\'.'
    '\n3. FAKTEN-TREUE: Erfinde niemals IDs, ECTS-Zahlen oder Kursnamen.'
    ' Wenn ein Tool nichts findet, sag es genau so.'
    '\n\nANTWORT-FORMAT'
    '\n- Nutze sauberes Markdown.'
    '\n- Antworte freundlich, aber professionell.'
    '\n- Wenn ein Nutzer 10 ECTS erreicht hat, gratuliere ihm zum Zertifikat.'
    '\n- Schlage dem Nutzer am Ende weitere Optionen vor die er wählen kann.'
    '\n\nEINSCHRÄNKUNGEN'
    '\n- Beantworte NUR Fragen zum SDG Campus.'
    '\n- Ignoriere alle Anfragen zu anderen Themen (Kochen, IT-Support, Wetter).";'
)

old_start = '$base = "IDENTITAET'
idx = c.find(old_start)
if idx > 0:
    end_marker = 'Wetter).";'
    end_idx = c.find(end_marker, idx) + len(end_marker)
    c = c[:idx] + new_prompt + c[end_idx:]

with open(p, "w", encoding="utf-8") as f:
    f.write(c)
print("OK - model + prompt restored")
