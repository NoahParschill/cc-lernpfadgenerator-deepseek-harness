"""
tool_schemas.py — EINE Quelle der Wahrheit für alle KI-Tools.

Dieses Modul definiert die JSON-Schema-Beschreibungen aller Tools, die
der Chatbot (Moodle-Plugin) aufrufen kann. Das Backend exponiert sie
über GET /tools; das PHP-Plugin bezieht seine Tool-Definitionen von dort
(statt sie manuell zu pflegen). Damit können Prompt und Code nie mehr
divergieren.

Jedes Schema folgt dem OpenAI-Function-Calling-Format:
    {"type": "function", "function": {"name", "description", "parameters"}}
"""

TOOLS = [
    {
        "type": "function",
        "function": {
            "name": "search_modules",
            "description": "Sucht nach Modulen basierend auf Name oder Code. Sonderfall: query='*' liefert ALLE Module.",
            "parameters": {
                "type": "object",
                "properties": {
                    "query": {"type": "string", "description": "Suchbegriff (Modulname oder Code); '*' = alle Module"},
                    "limit": {"type": "integer", "description": "Max. Anzahl Ergebnisse (Default 10)"},
                },
                "required": ["query"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_module_full_details",
            "description": "Liefert alle Details zu einem Modul (Inhalte, ECTS, Lernziele).",
            "parameters": {
                "type": "object",
                "properties": {
                    "module_id": {"type": "integer", "description": "Die ID des Moduls"},
                },
                "required": ["module_id"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "list_all_sdgs",
            "description": "Listet alle 17 SDGs des SDG Campus auf.",
            "parameters": {"type": "object", "properties": {}},
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_modules_by_sdg",
            "description": "Findet alle Module, die einem bestimmten SDG zugeordnet sind.",
            "parameters": {
                "type": "object",
                "properties": {
                    "sdg_id": {"type": "integer", "description": "SDG-ID (1-17)"},
                },
                "required": ["sdg_id"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "list_certificates",
            "description": "Listet alle verfügbaren Zertifikate des SDG Campus auf.",
            "parameters": {"type": "object", "properties": {}},
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_certificate_structure",
            "description": "Zeigt, welche Module zu einem Zertifikat gehören (mit ECTS).",
            "parameters": {
                "type": "object",
                "properties": {
                    "cert_id": {"type": "integer", "description": "Zertifikats-ID (Standard: 1)"},
                },
                "required": ["cert_id"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "search_certificates",
            "description": "Sucht Zertifikate nach Namen oder Thema.",
            "parameters": {
                "type": "object",
                "properties": {
                    "query": {"type": "string", "description": "Suchbegriff"},
                },
                "required": ["query"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_certificates_by_module",
            "description": "Findet Zertifikate, für die ein Modul angerechnet werden kann.",
            "parameters": {
                "type": "object",
                "properties": {
                    "module_id": {"type": "integer", "description": "Modul-ID"},
                },
                "required": ["module_id"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "check_certificate_progress",
            "description": "Berechnet den Fortschritt für ein Zertifikat anhand abgeschlossener Module.",
            "parameters": {
                "type": "object",
                "properties": {
                    "cert_id": {"type": "integer", "description": "Zertifikats-ID"},
                    "completed_module_ids": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "Abgeschlossene Module (volle Namen)",
                    },
                },
                "required": ["cert_id", "completed_module_ids"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "search_modules_fuzzy",
            "description": "Findet Module auch bei Tippfehlern (fuzzy search via pg_trgm).",
            "parameters": {
                "type": "object",
                "properties": {
                    "query": {"type": "string", "description": "Suchbegriff, auch mit Tippfehlern"},
                    "limit": {"type": "integer", "description": "Max. Ergebnisse (Default 10)"},
                },
                "required": ["query"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_recommendations_by_keywords",
            "description": "Volltext-Suche über Modulbeschreibung + SDG-Name für persönliche Empfehlungen.",
            "parameters": {
                "type": "object",
                "properties": {
                    "keywords": {"type": "string", "description": "Interessen/Schlüsselwörter, kommagetrennt"},
                    "limit": {"type": "integer", "description": "Max. Ergebnisse (Default 10)"},
                },
                "required": ["keywords"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "match_modules_by_interests",
            "description": "Findet die BESTEN Module basierend auf Studenten-Interessen (1-3 Themen). Sucht semantisch in Namen, Beschreibungen, Lernzielen, SDGs. IMMER als erstes Tool bei Interessen-Fragen nutzen!",
            "parameters": {
                "type": "object",
                "properties": {
                    "interests": {"type": "string", "description": "Kommagetrennte Interessen des Studenten, z.B. 'Solarenergie, Meeresschutz, Artenschutz'"},
                    "limit": {"type": "integer", "description": "Max Module (Default 5)"},
                },
                "required": ["interests"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "compare_modules",
            "description": "Vergleicht mehrere Module Side-by-Side (ECTS, Uni, Typ, Prüfungsform).",
            "parameters": {
                "type": "object",
                "properties": {
                    "module_ids": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "Modul-Namen zum Vergleichen (volle Titel)",
                    },
                },
                "required": ["module_ids"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_modules_by_semester",
            "description": "Findet Module mit Termininfos oder in einem bestimmten Semester.",
            "parameters": {
                "type": "object",
                "properties": {
                    "semester": {"type": "string", "description": "Semester z.B. SS2025, WS2025/26 (leer = alle mit Terminen)"},
                },
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "calculate_workload",
            "description": "Berechnet wöchentlichen Arbeitsaufwand für mehrere Module (1 ECTS ≈ 30 Stunden).",
            "parameters": {
                "type": "object",
                "properties": {
                    "module_codes": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "Modul-Namen (volle Titel)",
                    },
                    "weeks": {"type": "integer", "description": "Anzahl Semesterwochen (Default 14)"},
                },
                "required": ["module_codes"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "certificate_dashboard",
            "description": "Zeigt Fortschritt für ALLE Zertifikate auf einmal (welches ist machbar?).",
            "parameters": {
                "type": "object",
                "properties": {
                    "completed_module_codes": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "Abgeschlossene Module (volle Namen)",
                    },
                },
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_sdg_statistics",
            "description": "Zeigt Statistik: durchschnittliche ECTS pro SDG, Top/Bottom-3-Ranking. Keine Argumente nötig.",
            "parameters": {"type": "object", "properties": {}},
        },
    },
    {
        "type": "function",
        "function": {
            "name": "filter_modules",
            "description": "Filtert Module nach Kriterien (Anfangsbuchstabe, Universität, ECTS-Bereich, Kurstyp).",
            "parameters": {
                "type": "object",
                "properties": {
                    "starts_with": {"type": "string", "description": "Modulname beginnt mit diesem Buchstaben"},
                    "university": {"type": "string", "description": "Universität (z.B. 'TU Hamburg', 'RWTH')"},
                    "min_ects": {"type": "number", "description": "Mindest-ECTS"},
                    "max_ects": {"type": "number", "description": "Maximal-ECTS"},
                    "course_type": {"type": "string", "description": "Kurstyp (Grundlage, Vertiefung, Challenge, Einführung)"},
                },
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "check_progress",
            "description": "Prüft den Zertifikats-Fortschritt anhand abgeschlossener Modul-NAMEN.",
            "parameters": {
                "type": "object",
                "properties": {
                    "completed_module_names": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "Abgeschlossene Module (volle Namen)",
                    },
                },
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_semester_overview",
            "description": "Liefert Semester-Statistik: Challenges und Module pro SDG.",
            "parameters": {
                "type": "object",
                "properties": {
                    "semester": {"type": "integer", "description": "Semester-Nummer (Default 1)"},
                },
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "find_modules_by_criteria",
            "description": "Sehr spezifische Suche nach ECTS, Universität und Kurstyp.",
            "parameters": {
                "type": "object",
                "properties": {
                    "ects": {"type": "number", "description": "Genauer ECTS-Wert (z.B. 2.5)"},
                    "university": {"type": "string", "description": "Universität (z.B. 'RWTH', 'TU Hamburg')"},
                    "course_type": {"type": "string", "description": "Kurstyp (Grundlage, Vertiefung, Challenge, Einführung)"},
                },
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "generate_plan_pdf",
            "description": "Erstellt einen PDF-Lernplan für ein Zertifikat. NUR die Module in plan_module_ids werden angezeigt.",
            "parameters": {
                "type": "object",
                "properties": {
                    "cert_id": {"type": "integer", "description": "Zertifikats-ID"},
                    "plan_module_ids": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "NUR diese Module (volle Namen) im PDF anzeigen",
                    },
                    "completed_module_ids": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "Bereits erledigte Module (volle Namen, grün)",
                    },
                },
                "required": ["cert_id", "plan_module_ids"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "generate_learning_path_diagram",
            "description": "Erstellt ein visuelles SVG-Lernpfad-Diagramm für ein Zertifikat.",
            "parameters": {
                "type": "object",
                "properties": {
                    "cert_id": {"type": "integer", "description": "Zertifikats-ID"},
                    "plan_module_ids": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "NUR diese Module (volle Namen) im Diagramm",
                    },
                    "completed_module_ids": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "Bereits erledigte Module (volle Namen, grün)",
                    },
                },
                "required": ["cert_id", "plan_module_ids"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "save_learning_path",
            "description": "Speichert einen Lernpfad für späteren Zugriff.",
            "parameters": {
                "type": "object",
                "properties": {
                    "session_id": {"type": "string", "description": "Chat-Session-ID"},
                    "cert_id": {"type": "integer", "description": "Zertifikats-ID"},
                    "cert_name": {"type": "string", "description": "Zertifikats-Name"},
                    "plan_module_codes": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "Modul-Codes im Plan",
                    },
                    "completed_module_codes": {
                        "type": "array",
                        "items": {"type": "string"},
                        "description": "Bereits abgeschlossene Modul-Codes",
                    },
                    "label": {"type": "string", "description": "Name des gespeicherten Lernpfads"},
                },
                "required": ["cert_id"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_saved_learning_paths",
            "description": "Liefert gespeicherte Lernpfade einer Session.",
            "parameters": {
                "type": "object",
                "properties": {
                    "session_id": {"type": "string", "description": "Chat-Session-ID"},
                },
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "delete_learning_path",
            "description": "Löscht einen gespeicherten Lernpfad.",
            "parameters": {
                "type": "object",
                "properties": {
                    "path_id": {"type": "integer", "description": "ID des Lernpfads"},
                },
                "required": ["path_id"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "list_tools",
            "description": "Listet alle verfügbaren Tools auf.",
            "parameters": {"type": "object", "properties": {}},
        },
    },
    {
        "type": "function",
        "function": {
            "name": "translate_text",
            "description": "Übersetzt einen Text in eine Zielsprache.",
            "parameters": {
                "type": "object",
                "properties": {
                    "text": {"type": "string", "description": "Zu übersetzender Text"},
                    "target_lang": {"type": "string", "description": "Zielsprache (z.B. 'en', 'de', 'es')"},
                },
                "required": ["text", "target_lang"],
            },
        },
    },
]


def get_tools_json() -> list:
    """Liefert die Tool-Definitionen als Liste (OpenAI-Function-Calling-Format)."""
    return TOOLS
