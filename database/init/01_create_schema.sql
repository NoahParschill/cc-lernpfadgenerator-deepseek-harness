-- =========================================
-- Schema für Module-Management System
-- =========================================
-- Haupttabelle mit kompakten Modulinformationen
CREATE TABLE modules (
    id SERIAL PRIMARY KEY,
    module_code VARCHAR(50) NOT NULL UNIQUE, -- Oft IDs wie "SDG7-V1"
    module_name VARCHAR(300) NOT NULL,
    
    -- SDG Campus Spezifika
    sdg_id INTEGER CHECK (sdg_id BETWEEN 1 AND 17), -- Das primäre SDG (1-17)
    additional_sdgs INTEGER[], -- Falls ein Kurs mehrere SDGs abdeckt
    
    -- Kurs-Metadaten
    course_type VARCHAR(50), -- "Einführung", "Grundlage", "Vertiefung", "Challenge"
    delivery_format VARCHAR(100), -- "Online - Selbstlernangebot", "Synchron", "Blended-Learning"
    origin_university VARCHAR(100), -- z.B. "TU Hamburg", "RWTH Aachen"
    
    ects_credits DECIMAL(3,1) NOT NULL, -- Oft auch halbe Punkte möglich
    language VARCHAR(50) DEFAULT 'deutsch',
    lecturer VARCHAR(250), -- Modulverantwortliche
    
    -- Workload & Zeit
    workload_total_hours INTEGER,
    estimated_duration VARCHAR(100), -- "ca. 30 Stunden" oder "1 Semester"
    
    -- Links & Metadaten
    course_url VARCHAR(500), -- Link zur Lernplattform (moodle/sdg-campus)
    image_url VARCHAR(500), -- Für die Kachelansicht im Chatbot
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE sdgs (
    id INTEGER PRIMARY KEY, -- 1 bis 17
    title VARCHAR(200) NOT NULL, -- "Bezahlbare und saubere Energie"
    description TEXT, -- Kurzbeschreibung des Ziels
    icon_url VARCHAR(500),
    color_code VARCHAR(7) -- Der offizielle Hex-Code des SDGs für das UI
);

CREATE TABLE module_details (
    id SERIAL PRIMARY KEY,
    module_id INTEGER REFERENCES modules(id) ON DELETE CASCADE,
    
    -- Content & Outcomes
    abstract TEXT, -- Kurze Zusammenfassung
    learning_outcomes TEXT, -- Was lernt man?
    competencies TEXT[], -- Kompetenzen (T-Shape: fachlich, methodisch, sozial)
    content_structure TEXT, -- Gliederung der Lektionen/Kapitel
    
    -- Interaktive Elemente
    exam_type VARCHAR(200), -- "Quiz", "Projektarbeit", "Peer-Review"
    is_certificate_eligible BOOLEAN DEFAULT true, -- Führt es zu einem Zertifikat?
    
    -- Zusatzinfos
    literature TEXT[],
    target_group TEXT, -- "Für alle Studierenden", "Nur Ingenieure"
    
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE certificates (
    id SERIAL PRIMARY KEY,
    name VARCHAR(200) NOT NULL, -- z.B. "Zertifikat Nachhaltige Energie"
    required_ects INTEGER DEFAULT 10,
    description TEXT
);

-- Verknüpfung: Welche Module zählen für welches Zertifikat?
CREATE TABLE certificate_modules (
    certificate_id INTEGER REFERENCES certificates(id),
    module_id INTEGER REFERENCES modules(id),
    PRIMARY KEY (certificate_id, module_id)
);

CREATE INDEX idx_modules_sdg ON modules(sdg_id);
CREATE INDEX idx_modules_course_type ON modules(course_type);
CREATE INDEX idx_modules_university ON modules(origin_university);
-- Volltextsuche für Modulnamen und Beschreibungen
CREATE INDEX idx_modules_name_trgm ON modules USING gin (module_name gin_trgm_ops);

-- =========================================
-- Kommentare für die Tabelle modules
-- =========================================
COMMENT ON TABLE modules IS 'Zentrale Tabelle für Lernangebote des SDG-Campus';
COMMENT ON COLUMN modules.module_code IS 'Eindeutiger Identifikator, z.B. SDG7-G1 für SDG 7 Grundlage 1';
COMMENT ON COLUMN modules.sdg_id IS 'Primäres Nachhaltigkeitsziel (1-17), dem der Kurs zugeordnet ist';
COMMENT ON COLUMN modules.additional_sdgs IS 'Array weiterer betroffener SDGs für interdisziplinäre Kurse';
COMMENT ON COLUMN modules.course_type IS 'Klassifizierung: Einführung, Grundlage, Vertiefung oder Challenge';
COMMENT ON COLUMN modules.origin_university IS 'Partnerhochschule, die den Kurs bereitstellt (z.B. TUHH, RWTH)';
COMMENT ON COLUMN modules.delivery_format IS 'Lehrform, z.B. Online-Selbststudium oder hybride Angebote';

-- =========================================
-- Kommentare für die Tabelle sdgs
-- =========================================
COMMENT ON TABLE sdgs IS 'Referenztabelle der 17 Sustainable Development Goals der UN';
COMMENT ON COLUMN sdgs.color_code IS 'Offizieller Hex-Farbcode des SDGs für UI-Konsistenz';

-- =========================================
-- Kommentare für die Tabelle module_details
-- =========================================
COMMENT ON TABLE module_details IS 'Ausführliche Texte und Metadaten für die Kursanalyse (Lazy Loading)';
COMMENT ON COLUMN module_details.learning_outcomes IS 'Detaillierte Auflistung der Lernziele (Was/Womit/Wozu)';
COMMENT ON COLUMN module_details.competencies IS 'T-Shape Kompetenzen: fachlich, methodisch, sozial und persönlich';
COMMENT ON COLUMN module_details.is_certificate_eligible IS 'Gibt an, ob der Kurs für ein offizielles Zertifikat angerechnet werden kann';

-- =========================================
-- Kommentare für die Tabelle certificates
-- =========================================
COMMENT ON TABLE certificates IS 'Übergeordnete Zertifikate, die durch Kombination von Kursen erlangt werden';
COMMENT ON COLUMN certificates.required_ects IS 'Mindestanzahl an ECTS, die für dieses Zertifikat gesammelt werden müssen';

-- =========================================
-- Kommentare für die Verknüpfung
-- =========================================
COMMENT ON TABLE certificate_modules IS 'Zuordnungstabelle: Welche Kurse sind für welches Zertifikat anrechenbar';