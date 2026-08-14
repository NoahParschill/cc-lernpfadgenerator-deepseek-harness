-- ============================================================================
-- ECTS-Datenkorrektur für den SDG Campus Lernpfadgenerator
-- Quelle: Benchmark-Abgleich (150-Fragen-Audit, 13.08.2026)
-- Erwartetes Schema: Einführung = 1 ECTS, Grundlage = 2, Vertiefung = 2, Challenge = 3
-- ============================================================================
-- WICHTIG: Nur anwenden, wenn die aktuellen Werte NICHT bewusst von der echten
-- SDG-Campus-Realität abweichen (z. B. wenn "Campus Grün" tatsächlich 2,5 ECTS hat).
-- Die Anomalien verursachen im Chatbot sichtbare Fehler (falsche ECTS-Summen).
-- ============================================================================

BEGIN;

-- 1) "Campus Grün" — Challenge mit 2.5 ECTS (Schema: Challenge = 3)
UPDATE modules SET ects_credits = 3.0 WHERE module_code = 'SDG11-CH-CG';

-- 2) "Mobilität und Verkehr der nachhaltigen Stadt" — Vertiefung mit 3.0 (Schema: 2)
UPDATE modules SET ects_credits = 2.0 WHERE module_code = 'SDG11-V-MVN';

-- 3) Drei SDG7-Vertiefungen mit 1.0 (Schema: Vertiefung = 2)
UPDATE modules SET ects_credits = 2.0
 WHERE module_code IN ('SDG7-V-BMK', 'SDG7-V-PTL', 'SDG7-V-GHCE');

-- 4) "ETC-Challenge" — mutmaßlicher Datenmüll: Grundlage mit NULL ECTS und NULL Uni.
--    Vor dem Löschen prüfen, ob es sich um einen bewusst angelegten Platzhalter handelt.
-- DELETE FROM modules WHERE module_code = 'SDG7-G-ETC';

COMMIT;

-- ============================================================================
-- Offener Punkt (kein Auto-Fix): der Einführungskurs trägt den Code "SDG0-E-ENT".
-- Das "SDG0" erscheint dadurch in Diagramm-Tags als vermeintlich "ungültiges SDG".
-- Optionen: (a) Code umbenennen, (b) Diagramm-Rendering mappt SDG0 -> "Einführung".
-- ============================================================================
