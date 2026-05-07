-- =========================================
-- Schema für Module-Management System
-- =========================================
-- Haupttabelle mit kompakten Modulinformationen

CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE TABLE modules (
    id SERIAL PRIMARY KEY,
    module_code VARCHAR(50) NOT NULL UNIQUE, -- Oft IDs wie "SDG7-V1"
    module_name VARCHAR(300) NOT NULL,
    
    -- SDG Campus Spezifika
    sdg_id INTEGER CHECK (sdg_id BETWEEN 1 AND 17), -- Das primäre SDG (1-17)
    
    -- Kurs-Metadaten
    course_type VARCHAR(50), -- "Einführung", "Grundlage", "Vertiefung", "Challenge"
    delivery_format VARCHAR(100), -- "Online - Selbstlernangebot", "Synchron", "Blended-Learning"
    origin_university VARCHAR(100), -- z.B. "TU Hamburg", "RWTH Aachen"
    
    ects_credits DECIMAL(3,1), -- Geändert auf optional, da ETC-Challenge null hat
    lecturer VARCHAR(250), -- Modulverantwortliche
    
    -- Workload & Zeit
    workload_total_hours VARCHAR(50),
    
    -- Links & Metadaten
    course_url VARCHAR(500), -- Link zur Lernplattform (moodle/sdg-campus)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE sdgs (
    id INTEGER PRIMARY KEY, -- 1 bis 17
    title VARCHAR(200) NOT NULL, -- "Bezahlbare und saubere Energie"
    description TEXT -- Kurzbeschreibung des Ziels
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
