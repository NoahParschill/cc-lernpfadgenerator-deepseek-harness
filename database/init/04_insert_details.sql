INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    1, -- Platzhalter für die tatsächliche module_id
    'Dieses Seminar untersucht die komplexen Beziehungen zwischen Namibia und Deutschland am Beispiel von grünem Wasserstoff. Im Fokus stehen soziale, wirtschaftliche, ökologische und technologische Dimensionen sowie die kritische Betrachtung der Partnerschaft im Kontext globaler Nachhaltigkeitsziele.', 
    'Studierende können grundlegende Fakten zur deutsch-namibischen Beziehung und grünem Wasserstoff wiedergeben. Sie sind in der Lage, Herausforderungen nachhaltiger Entwicklung zu identifizieren, die Technologie kritisch in Bezug auf Klimagerechtigkeit und indigene Völker zu kontextualisieren sowie die gemeinsame Kolonialgeschichte (Völkermord an Herero und Nama) und aktuelle Versöhnungsprozesse zu reflektieren.', 
    ARRAY['Kritisches Denken', 'Interkulturelle Kompetenz', 'Nachhaltigkeitsbewusstsein', 'Systemdenken', 'Klimagerechtigkeit', 'Historische Reflexion'], 
    'Der Kurs umfasst 8 Kapitel. Jedes Kapitel besteht aus einem dreistündigen Workshop sowie verpflichtenden Vorbereitungsaufgaben. Teil des Programms sind Gastvorträge sowie eine Führung im Linden-Museum Stuttgart.', 
    'Projektarbeit (Selbstgewählte Challenge, z. B. Essay, Kurzfilm oder Präsentation)', 
    true, 
    NULL, -- Spezifische Literaturtitel werden im Text nicht genannt
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    2, -- Platzhalter für die tatsächliche module_id
    'Dieser Kurs befasst sich mit der Diskrepanz zwischen diversen studentischen Lebensrealitäten (z. B. Care-Arbeit, Nebenjobs) und starren Hochschulstrukturen. Im Rahmen einer Challenge entwickeln Studierende explorativ und kritisch neue Lösungsansätze für eine flexiblere Gestaltung von Studium und Lehre.', 
    'Die Teilnehmenden erlernen die Analyse institutioneller Strukturen und deren Einfluss auf die Lernerfahrung. Sie entwickeln die Fähigkeit, partizipative und interdisziplinäre Konzepte zu entwerfen, diese überzeugend zu visualisieren und zu präsentieren sowie den eigenen Lernprozess kritisch zu reflektieren.', 
    ARRAY['Systemanalyse', 'Design Thinking', 'Interdisziplinäre Teamarbeit', 'Präsentationstechniken', 'Partizipative Methodik'], 
    'Der Kurs folgt der Methode des Challenge-based Learning (CBL) und gliedert sich in drei Hauptphasen: 1. Engage (Problemidentifikation & Fokus), 2. Investigate (Recherche & Analyse), 3. Act (Entwicklung von Lösungen & Prototypen). Begleitend finden wöchentliche Online-Synchron-Termine und Sprechstunden statt.', 
    'Projektarbeit (Video-/Audio-Pitch und PDF-Dokumentation)', 
    true, 
    NULL, -- Keine spezifische Literatur in der Beschreibung angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    3, -- Platzhalter für die tatsächliche module_id
    'Das Seminar fungiert als Reallabor zur Konzeption und Erprobung von Begrünungs- und Freiraumstrategien auf dem Campus der HCU. Im Fokus stehen Klimaanpassung, Biodiversität und nachhaltige Freiflächengestaltung durch systematische Beobachtungen, Analysen und kleinmaßstäbliche Experimente.', 
    'Die Studierenden lernen, Fragestellungen für forschendes Lernen in realen Kontexten zu entwickeln. Sie erwerben Kompetenzen in der Beobachtung, Analyse und Dokumentation von Standorten, entwickeln experimentell-praktische Gestaltungskompetenzen und reflektieren ökologische sowie klimatische Wirkungen.', 
    ARRAY['Forschendes Lernen', 'Stadtraumanalyse', 'Ökologische Reflexion', 'Interdisziplinäre Zusammenarbeit', 'Präsentationskompetenz', 'Experimentelle Gestaltung'], 
    '1. Freiraum lesen (Erkundung, Mapping von Umwelteinflüssen & Nutzung); 2. Freiraum entwerfen (Identifikation von Potenzialen & Projektideen); 3. Freiraum qualifizieren (Zieldefinition & Umsetzungsfahrplan); Abschluss: Öffentliche Ausstellung der Ergebnisse.', 
    'Projektarbeit', 
    true, 
    NULL, -- Keine spezifische Literatur in der Beschreibung angegeben
    'Studierende der HCU und interessierte Teilnehmende des SDG Campus'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    4, -- Platzhalter für die tatsächliche module_id
    'Dieser Selbstlernkurs untersucht die tiefgreifenden Ungleichheiten in Städten weltweit durch die Linse von "Race, Class und Gender" – dem sogenannten Dreieck der Unterdrückung. Anhand von Fallbeispielen, unter anderem aus Deutschland, wird analysiert, wie systemische Machtstrukturen den städtischen Alltag prägen und wie Visionen für gerechtere Städte aussehen könnten.', 
    'Nach Abschluss können die Studierenden das Zusammenspiel von Race, Class und Gender im urbanen Raum analysieren und städtische Systeme sowie politische Maßnahmen auf strukturelle Benachteiligungen hin kritisieren. Sie sind in der Lage, aktuelle urbane Herausforderungen zu bewerten und Lösungsansätze gegen Diskriminierung zu entwerfen.', 
    ARRAY['Intersektionalitätsanalyse', 'Systemkritik', 'Stadtsoziologie', 'Evaluierung von Machtstrukturen', 'Soziale Gerechtigkeit'], 
    '1. Definitionen & Konzepte; 2. Wohnraumungleichheit (Obdachlosigkeit, Wohnungspolitik); 3. Ungleichheit in der Arbeitswelt (Care-Arbeit, Gig-Economy); 4. Mobilität; 5. Umweltgerechtigkeit (Abfall, Hitze); 6. Sicherheit (Polizei, Verkehrsunfälle); 7. Wege zur Gerechtigkeit & Solidarität.', 
    'Quiz (Lektionstests)', 
    true, 
    NULL, -- Keine spezifische Literaturliste angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    5, -- Platzhalter für die tatsächliche module_id
    'Dieser Kurs befasst sich mit dem 14. Ziel für nachhaltige Entwicklung (SDG 14) und untersucht kritische Bedrohungen für die Weltmeere. Behandelt werden Themen wie Ozeanerwärmung, Plastikverschmutzung, Überfischung, Versauerung und Konzepte zum Meeresschutz.', 
    'Studierende können nach Abschluss die Kernziele von SDG 14 benennen, die ökologische Bedeutung der Ozeane verstehen und die Auswirkungen menschlichen Handelns (z. B. Überfischung, Plastik) auf marine Ökosysteme erklären. Zudem sind sie in der Lage, Lösungsansätze zur Minderung dieser Effekte zu entwickeln.', 
    ARRAY['Ökosystemverständnis', 'Ursachenanalyse', 'Umweltbewusstsein', 'Nachhaltigkeitsmanagement', 'Problemlösungskompetenz'], 
    'Der Kurs ist modular in fünf Hauptthemen gegliedert: 1. Erwärmung der Ozeane, 2. Plastikverschmutzung, 3. Überfischung, 4. Versauerung der Meere, 5. Schutz der Ozeane. Jeder Abschnitt umfasst Aufwärmfragen, inhaltliche Vertiefung (Ursachen/Auswirkungen), Kurztests sowie Reflexionsaufgaben.', 
    'Quiz (Kurztests pro Kapitel)', 
    true, 
    NULL, -- Keine spezifische Literaturliste angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    6, -- Platzhalter für die tatsächliche module_id
    'Dieser Selbstlernkurs untersucht urbane Ungleichheiten durch das „Dreieck der Unterdrückung“ (Rasse, Klasse, Gender). Ziel ist es, die systemische und strukturelle Natur städtischer Herausforderungen anhand globaler Fallstudien und Beispielen aus Deutschland zu verstehen und Machtsysteme kritisch zu hinterfragen.', 
    'Studierende können nach Abschluss die Überschneidungen von Identitätsmerkmalen und deren Auswirkungen auf städtische Erfahrungen analysieren. Sie sind in der Lage, voreingenommene städtische Systeme zu identifizieren, aktuelle Herausforderungen zu bewerten und Lösungen zur Bekämpfung von Diskriminierung in Städten zu entwerfen.', 
    ARRAY['Intersektionalitätsanalyse', 'Systemkritik', 'Soziale Gerechtigkeit', 'Stadtsoziologie', 'Kritisches Denken'], 
    '1. Konzepte von Macht & Unterdrückung; 2. Wohnungsungleichheiten (Obdachlosigkeit, Politik); 3. Arbeitsungleichheiten (Care-Arbeit, Gig-Economy); 4. Mobilität (ÖPNV); 5. Umweltungleichheiten (Müll, Hitze); 6. Sicherheit (Polizei); 7. Solidarität & Wege zur Gerechtigkeit.', 
    'Quiz (Kapitel-Abschlusstests)', 
    true, 
    NULL, -- Keine spezifische Literaturliste angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    7, -- Platzhalter für die tatsächliche module_id
    'Dieser Kurs behandelt die Lärmbelästigung als kritisches Thema für die öffentliche Gesundheit und die städtische Lebensqualität. Er bietet eine Einführung in die Definition von Lärm, dessen Quellen und Auswirkungen sowie technologische und städtebauliche Strategien zur Lärmminderung und zum Lärmmanagement.', 
    'Studierende können nach Abschluss Konzepte wie Klanglandschaft und Lärmbelästigung erklären sowie Einheiten und Standards zur Lärmbeurteilung diskutieren. Sie sind in der Lage, Lärmquellen und deren Auswirkungen zu identifizieren, verschiedene Minderungsstrategien zu vergleichen und städtebauliche Maßnahmen anhand von Fallstudien zu bewerten.', 
    ARRAY['Lärmbewertung und -messung', 'Städtebauliches Lärmmanagement', 'Analytisches Denken', 'Gesundheitsprävention', 'Rechtlicher Rahmen des Immissionsschutzes'], 
    '1. Definitionen von Klang und Lärm; 2. Lärmbewertung (Methoden & Einheiten); 3. Lärmquellen (Verkehr, Industrie, Bau); 4. Auswirkungen (Gesundheit & Ökosysteme); 5. Richtlinien zum Lärmmanagement; 6. Strategien zur Lärmminderung; 7. Fallstudien (Vientiane, Dhaka, Zürich).', 
    'Quiz (Kapitel Abschlusstests)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    8, -- Platzhalter für die tatsächliche module_id
    'Dieser Kurs bietet eine grundlegende Einführung in das Konzept der Nachhaltigkeit und die Rolle moderner Technologien bei der Bewältigung globaler Herausforderungen wie dem Klimawandel. Behandelt werden Handlungsfelder wie Energieversorgung, Ernährung und Kreislaufwirtschaft im Kontext der 17 UN-Nachhaltigkeitsziele.', 
    'Nach Abschluss können die Studierenden die Dimensionen und Prinzipien der Nachhaltigkeit erläutern und auf Fallbeispiele anwenden. Sie sind in der Lage, die 17 SDGs der UN zu skizzieren, Nachhaltigkeitstechnologien hinsichtlich ihres Potenzials einzuschätzen und konkrete Handlungsperspektiven für ihren Alltag zu entwickeln.', 
    ARRAY['Nachhaltigkeitskompetenz', 'Technologiefolgenabschätzung', 'Systemorientiertes Denken', 'Kritische Reflexion', 'Handlungsorientierung'], 
    '1. Konzepte, Prinzipien und Bewertung von Nachhaltigkeit; 2. Entwicklung und Überblick der UN-Nachhaltigkeitsziele (SDGs); 3. Detailbetrachtung ausgewählter SDGs und (technologischer) Lösungen; 4. Aktuelle Forschung zu Nachhaltigkeitstechnologien; 5. Handlungsperspektiven im Alltag.', 
    'Quiz (Prüfungsaufgaben am Ende der Lerneinheiten)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    9, -- Platzhalter für die tatsächliche module_id
    'Dieser Kurs vermittelt die Relevanz digitaler Open-Source-Tools für die nachhaltige Stadtplanung. Im Zentrum steht das „Toolkit for Open and Sustainable City Planning and Analysis“ (TOSCA), ein webbasiertes Geographisches Informationssystem (GIS). Der Kurs kombiniert theoretisches Basiswissen über die Digitalisierung der Stadtplanung mit technologischer Anwendung.', 
    'Die Absolvierenden verstehen die Rolle digitaler Werkzeuge in der modernen Planung sowie die Vorteile von Open-Source-Lösungen. Sie erlangen Grundkenntnisse über GIS-Funktionen und können das TOSCA-Toolkit zur Adressierung von SDG 11-Herausforderungen bewerten sowie methodisch fundierte Anwendungsfälle (Use Cases) für reale Szenarien entwickeln.', 
    ARRAY['Digitale Stadtplanung', 'Geographische Informationssysteme (GIS)', 'Open-Source-Methodik', 'Datenbasierte Stadtanalyse', 'Anwendungsfall-Entwicklung', 'Nachhaltige Governance'], 
    '1. Planung & Governance im digitalen Zeitalter; 2. Digitale Werkzeuge für SDG 11; 3. Einführung in die Offene Definition & Open GIS; 4. Vorstellung des TOSCA-Toolkits und Pilotfälle; 5. Methodische Entwicklung eines Anwendungsfalls; 6. Reflexion über TOSCA zur Erreichung der SDGs.', 
    'Quiz (Kapitel Abschlusstests)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    10, -- Platzhalter für die tatsächliche module_id
    'Dieser Grundlagenkurs führt in das UN-Nachhaltigkeitsziel 11 (SDG 11) ein, welches darauf abzielt, Städte und Siedlungen inklusiv, sicher, widerstandsfähig und nachhaltig zu gestalten. Der Kurs beleuchtet die globalen Herausforderungen der Verstädterung sowie Lösungsansätze in den Bereichen Wohnen, Verkehr und öffentliche Räume.', 
    'Nach Abschluss des Moduls können die Teilnehmenden die Unterziele des SDG 11 benennen, Grundbegriffe der Stadtentwicklung erläutern und nationale wie internationale Trends analysieren. Sie sind in der Lage, Herausforderungen zur Zielerreichung zu identifizieren, Projekte kriteriengeleitet zu beurteilen und eine reflektierte Haltung zur nachhaltigen Stadtplanung einzunehmen.', 
    ARRAY['Nachhaltigkeitsbewusstsein', 'Verständnis urbaner Systeme', 'Analyse von Urbanisierungstrends', 'Kritische Reflexion', 'Grundlagen der Stadtplanung'], 
    'Der Kurs ist modular aufgebaut: 1. Einführung & Unterziele des SDG 11; 2. Wohnraum & Grundversorgung; 3. Verkehrssysteme; 4. Verstädterung & Siedlungsplanung; 5. Weltkultur- & Naturerbe; 6. Katastrophenschutz; 7. Umweltbelastungen in Städten; 8. Zugang zu öffentlichen Räumen; Abschluss: Akteure der Stadtplanung & internationale Zusammenarbeit.', 
    'Quiz (Kapitel Abschlusstests)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen (Grundlagenkurs)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    11, -- Fortlaufende ID basierend auf den vorherigen Beispielen
    'Dieser Kurs untersucht den Wandel der städtischen Mobilität im Kontext von SDG 11. Im Fokus stehen Innovationen wie Elektrofahrzeuge, autonomes Fahren und Shared-Mobility-Dienste sowie die Neukonzeption bestehender Systeme wie ÖPNV und Radverkehr. Dabei werden ökologische, soziale und wirtschaftliche Auswirkungen sowie Chancen und Hindernisse dieses Wandels analysiert.', 
    'Studierende können nach Abschluss die historische und zukünftige Entwicklung städtischer Mobilität erklären, zentrale Veränderungen des Mobilitätswandels beschreiben und die zugrundeliegenden Konzepte analysieren. Sie sind in der Lage, Herausforderungen zu diskutieren, die Rollen verschiedener Akteure zu benennen und die globale Dimension der Mobilitätswende zu bewerten.', 
    ARRAY['Mobilitätsanalyse', 'Technologiefolgenabschätzung', 'Systemisches Denken', 'Trendforschung', 'Nachhaltigkeitsbewertung'], 
    '1. Einführung in die städtische Mobilität und den Veränderungsbedarf; 2. Neue Trends (Elektrifizierung, Automatisierung, Mikromobilität); 3. Neukonzeption alter Verkehrsträger; 4. Grundsätze der Mobilitätswende; 5. Chancen und Hindernisse; 6. Rolle der Stadtplanung; 7. Akteure der Mobilitätswende; 8. Internationale Dimension.', 
    'Quiz (Kapitel Abschlusstests)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    12, -- Fortlaufende ID basierend auf den vorherigen Beispielen
    'Aufbauend auf dem Basiskurs zu SDG 11 vertieft dieser Kurs das Wissen über städtische Verkehrslösungen und deren Einfluss auf den Lebensraum. Die Teilnehmenden lernen die Ursprünge von Verkehr zu erklären, Mobilitätsparameter zu verstehen und Herausforderungen für nachhaltige Verkehrsdesigns zu analysieren.', 
    'Die Absolvierenden sind in der Lage, die Entstehung von Verkehr sowie grundlegende Mobilitätskonzepte zu erklären und Herausforderungen im Transportwesen zu analysieren. Sie können Verknüpfungen zu verwandten Disziplinen herstellen, verschiedene Ansätze zur nachhaltigen Verkehrsgestaltung benennen und Best-Practice-Beispiele in ihre Argumentation einbeziehen.', 
    ARRAY['Verkehrssystemplanung', 'Mobilitätsanalyse', 'Interdisziplinäres Denken', 'Nachhaltiges Design', 'Kritische Reflexion'], 
    '1. Grundlagen (Mobilitätsbegriff, Verkehrsentstehung & Kenngrößen); 2. Herausforderungen für Städte und Kommunen; 3. Bausteine für nachhaltige Mobilität (Lösungsstrategien & Akteure); 4. Best Practice (Fallstudien zur Transformation des Verkehrssektors).', 
    'Quiz (Abschlusstests am Ende jedes Kapitels)', 
    true, 
    NULL, -- Keine spezifische Literaturliste angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    13, -- Fortlaufende ID
    'Die ETC-Challenge (Energy Transition Challenge) befasst sich mit dem SDG 7 (Bezahlbare und saubere Energie). Es handelt sich um ein praxisorientiertes Format, das auf den Prinzipien des Service-Learnings basiert.', 
    'Teilnehmende entwickeln Lösungen für reale Herausforderungen im Kontext der Energiewende und lernen, akademisches Wissen in gesellschaftlich relevanten Projekten anzuwenden.', 
    ARRAY['Energiewende', 'Projektmanagement', 'Service-Learning', 'Interdisziplinäre Zusammenarbeit'], 
    NULL, -- Keine Gliederung im Text vorhanden
    'Projektarbeit', -- Typisch für Service-Learning und Challenges
    true, 
    NULL, 
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    14, -- Fortlaufende ID
    'Dieser Kurs bietet eine praxisnahe Einführung in die moderne Vergärungstechnologie zur Erzeugung von Biogas aus Biomasse (Biomüll, Speisereste, Gülle). Am Beispiel der Biogasanlage Fulda werden alle Prozessschritte von der Fermentation bis zur Einspeisung in das Erdgasnetz erläutert, unterstützt durch virtuelle 360°-Rundgänge.', 
    'Die Studierenden verstehen die Phasen der anaeroben Vergärung (Hydrolyse, Acidogenese, Acetogenese, Methanogenese) sowie die Unterschiede zwischen Nass- und Trockenfermentation. Sie können verschiedene Reaktortypen (z. B. DRANCO, VALORGA) benennen, die aerobe Vergärung und Gasaufbereitung erklären und Naturschutzmaßnahmen im Anlagenbetrieb einordnen.', 
    ARRAY['Vergärungstechnologie', 'Biochemische Prozessanalyse', 'Anlagentechnik', 'Bioenergiewirtschaft', 'Umweltmanagement'], 
    '1. Virtueller 360°-Rundgang & Standorthistorie; 2. Theoretische Grundlagen der anaeroben Vergärung; 3. Prozessschritte der Nass- und Trockenfermentation; 4. Vergleich verschiedener Reaktortypen; 5. Grundlagen der aeroben Vergärung & Kompostierung; 6. Gasaufbereitung & Ausgleichsmaßnahmen.', 
    'Quiz (Multiple-Choice Test)', 
    true, 
    NULL, -- Keine spezifische Literaturliste angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    15, -- Fortlaufende ID
    'Dieser Kurs untersucht die soziale Dimension der Nachhaltigkeit und die zentrale Rolle der Gesellschaftsorganisation. Basierend auf SDG 16 (Frieden, Gerechtigkeit und starke Institutionen) werden philosophische Konzepte von Freiheit und Gleichheit analysiert. Ein besonderer Fokus liegt auf der Frage, wie Technologien unsere soziale Realität formen und welche ethischen Verantwortungen daraus entstehen.', 
    'Nach Abschluss des Moduls verstehen die Studierenden das Konzept der sozialen Nachhaltigkeit im Kontext der SDGs sowie philosophischer Diskurse. Sie können theoretisches Wissen auf reale Szenarien anwenden und verfügen über ein begriffliches Instrumentarium, um technologischen Fortschritt mit sozialer Verantwortung in ihrem Berufsalltag zu verknüpfen.', 
    ARRAY['Ethische Reflexion', 'Philosophische Begriffsanalyse', 'Soziale Verantwortung', 'Technikfolgenabschätzung', 'Gerechtigkeitstheorien'], 
    '1. Einführung in die soziale Nachhaltigkeit; 2. Die SDGs als globaler Rahmen für nachhaltige Gesellschaften; 3. Konzepte der Freiheit (Philosophische Untersuchung); 4. Konzepte der Gleichheit (Gleichbehandlung vs. Differenzierung); 5. Technologische Einflüsse auf Freiheit und Gleichheit im Alltag.', 
    'Quiz (Abschließender Multiple-Choice Test)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    16, -- Fortlaufende ID
    'In diesem Kurs lernen Studierende, kreative Lösungen für komplexe gesellschaftliche und ökologische Herausforderungen zu entwickeln. Aktuell liegt der Fokus auf der "Zukunftswerkstatt für die Mobilität von morgen", in der innovative Konzepte für eine effiziente und klimafreundliche urbane Mobilität in Hamburg erarbeitet werden.', 
    'Die Absolvierenden können spezifische Probleme identifizieren und analysieren, kreative Lösungen sowohl eigenständig als auch im Team entwickeln sowie Werkzeuge zur Problemanalyse, Ideengenerierung und -bewertung praktisch anwenden. Sie beherrschen zudem interaktive und kollaborative Methoden in digitalen Lernumgebungen.', 
    ARRAY['Ideenmanagement', 'Kreativitätsmethoden', 'Kollaboratives Arbeiten', 'Problemanalyse', 'Kritisches Denken', 'Innovationsfähigkeit'], 
    'Der Kurs ist in drei CBL-Phasen (Challenge-based Learning) gegliedert: 1. Engage (Problemidentifikation), 2. Investigate (Recherche & Ideenfindung), 3. Action (Präsentation & Reflexion). Begleitend finden vier thematische Workshops statt: Kennenlernen, Problemsinsel (Analyse), Kreativland (Lösungssuche) und Sieb-Iriens (Bewertung/Selektion).', 
    'Projektarbeit (Dokumentation der Lösungsfindung und Workshop-Teilnahme)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    17, -- Fortlaufende ID
    'Dieser Vertiefungskurs baut auf dem Grundlagenwissen zu SDG 11 auf und fokussiert sich auf urbane Verkehrslösungen. Er vermittelt ein tiefes Verständnis für die Entstehung von Verkehr, Mobilitätskenngrößen und die Analyse mobilitätsbezogener Herausforderungen, um nachhaltige Lösungsansätze für städtische Lebensräume zu entwickeln.', 
    'Nach Abschluss können die Teilnehmenden die Entstehung von Verkehr sowie Grundbegriffe und Kenngrößen der Mobilität erklären. Sie sind in der Lage, Herausforderungen der Verkehrsplanung zu analysieren, Verknüpfungspunkte zu verwandten Fachgebieten zu erkennen und Lösungswege für eine nachhaltige Verkehrsgestaltung unter Einbeziehung von Best-Practice-Beispielen zu benennen.', 
    ARRAY['Verkehrssystemplanung', 'Mobilitätsanalyse', 'Nachhaltige Verkehrsgestaltung', 'Interdisziplinäres Denken', 'Reflexionskompetenz'], 
    '1. Grundlagen (Mobilitätsbegriff, Verkehrsentstehung, Quantifizierung); 2. Herausforderungen für Städte und Gemeinden; 3. Bausteine für nachhaltige Mobilität (Strategien & Akteure); 4. Best Practice (Transformation zu nachhaltigen Verkehrslösungen anhand von drei Beispielen).', 
    'Quiz (Abschlusstests am Ende jedes Kapitels)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    18, -- Fortlaufende ID
    'Dieser Grundlagenkurs befasst sich mit der Definition und Bewertung von Ungleichheit im Kontext der SDGs. Er analysiert historische Entwicklungen sowie aktuelle Dynamiken und Konsequenzen von Ungleichheit. Zudem werden politische Strategien zur Reduktion von Ungleichheiten und individuelle Handlungsmöglichkeiten thematisiert.', 
    'Die Studierenden entwickeln ein tiefgehendes Verständnis für Formen und Ursachen von Ungleichheit. Sie erlernen die Identifikation und Analyse von Ungleichheitsmustern (national und international) und erwerben die Kompetenz, Strategien und Politiken zu entwerfen, die auf die Bedürfnisse marginalisierter Bevölkerungsgruppen eingehen.', 
    ARRAY['Ungleichheitsanalyse', 'Intersektionalität', 'Politikentwicklung', 'Kritische Selbstreflexion', 'Soziale Gerechtigkeit'], 
    '1. Historische Einführung (Entstehung globaler Ungleichheit); 2. Strukturen & Kategorien (Klasse, Klassismus, Milieu, Intersektionalität); 3. Ausmaß der Ungleichheit (Deutschland & weltweit); 4. Sensibilisierung & Reflexion der eigenen Rolle; 5. Anwendung: Akteure, Stadtplanung und Corona-Krise.', 
    'Quiz (Quizze und Zuordnungsaufgaben)', 
    true, 
    NULL, -- Es werden Buchkapitel erwähnt, aber keine konkreten Titel gelistet
    'Studierende aller Fachrichtungen (keine Vorkenntnisse benötigt)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    19, -- Fortlaufende ID
    'Das Seminar Campus Acker ist ein forschungsorientiertes Reallabor zur urbanen Landwirtschaft. Im Fokus stehen das Kennenlernen und Testen nachhaltiger Anbau- und Bewirtschaftungsansätze auf dem Innovationsareal Hamburg-Öjendorf. Studierende untersuchen Zusammenhänge zwischen Standort, Pflege und Wachstum und entwickeln Konzepte zur öffentlichen Präsentation dieser Themen.', 
    'Die Studierenden erwerben grundlegende Einblicke in die urbane Landwirtschaft als Forschungsfeld und lernen, empirische Beobachtungen systematisch zu erfassen und auszuwerten. Sie entwickeln Hypothesen zu nachhaltigen Bewirtschaftungsformen, reflektieren ökologische und soziale Aspekte und stärken ihre Fähigkeit zum wissenschaftlichen Arbeiten in realen Praxiszusammenhängen.', 
    ARRAY['Urbane Landwirtschaft', 'Empirische Datenerhebung', 'Hypothesenbildung', 'Wissenschaftliches Arbeiten', 'Nachhaltige Bewirtschaftung', 'Interdisziplinäre Teamarbeit'], 
    '1. Acker verstehen (Erkundungstour, Analyse von Akteuren & Infrastruktur, Mapping); 2. Acker entwerfen (Potenzialanalyse & Projektentwicklung für die Öffentlichkeit); 3. Acker qualifizieren (Diskussion von Umsetzungsfahrplänen & Wirksamkeit); Abschluss: Öffentliche Ausstellung.', 
    'Projektarbeit (Ausstellungsbeitrag und Booklet)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende der HCU und Teilnehmende des SDG Campus'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    20, -- Fortlaufende ID
    'Blau-grüne Infrastrukturen (BGI) verknüpfen Wasserflächen und Grünräume, um städtische Räume gegenüber dem Klimawandel (z. B. Überflutungen, Hitze) zu wappnen. Der Kurs untersucht, wie BGI biologische Vielfalt fördert und die Lebensqualität steigert, während er die Chancen und Hindernisse beim Übergang von konventioneller zu naturbasierter Infrastruktur analysiert.', 
    'Nach erfolgreichem Abschluss können die Studierenden die Entwicklung und das Zukunftspotenzial von BGI erläutern sowie deren Beitrag zur Klimaresilienz diskutieren. Sie sind in der Lage, Schlüsselelemente der BGI zu benennen, Herausforderungen bei der Umsetzung zu beschreiben, internationale Best-Practice-Beispiele zu vergleichen und ein eigenes BGI-Projekt zu konzipieren.', 
    ARRAY['Klimaanpassung', 'Regenwassermanagement', 'Stadtökologie', 'Resilienzplanung', 'Nachhaltige Infrastrukturgestaltung'], 
    '1. Einführung & Geschichte der BGI; 2. Ökologischer, sozialer und wirtschaftlicher Nutzen; 3. Funktionen und Schlüsselelemente; 4. Planung und Bau von BGI; 5. Implementierung (Chancen & Hindernisse); 6. Internationale Fallstudien (u. a. Hamburg, Singapur, Kopenhagen, Vancouver).', 
    'Quiz und Projektentwurf', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    21, -- Fortlaufende ID
    'Dieser Kurs vermittelt fundiertes Wissen über die Produktion, Speicherung, den Transport und die Nutzung von grünem Wasserstoff sowie dessen Derivaten. Als Schlüsseltechnologie für die Dekarbonisierung ermöglicht grüner Wasserstoff die Speicherung und den flexiblen Transport von Wind- und Sonnenenergie in einem klimaneutralen Energiesystem.', 
    'Nach Abschluss können die Studierenden die Rolle von grünem Wasserstoff in treibhausgasneutralen Energiesystemen erklären und die wichtigsten Technologien der Bereitstellungskette beschreiben. Sie sind in der Lage, Schnittstellen in Wasserstoff-Lieferketten zu analysieren, Importoptionen für wasserstoffbasierte Energieträger zu vergleichen und geeignete Einsatzmöglichkeiten für Industrie und Verkehr zu entwerfen.', 
    ARRAY['Wasserstofftechnologie', 'Energiesystemanalyse', 'Nachhaltige Lieferketten', 'Dekarbonisierungsstrategien', 'Technologiebewertung'], 
    '1. Einführung & Hintergrund zu grünem Wasserstoff; 2. Wasserstoffproduktion; 3. Speicherung und Transport; 4. Ammoniak als Wasserstoffträger; 5. Kohlenstoffbasierte Wasserstoffträger; 6. Nutzung von Wasserstoff (Industrie & Verkehr); 7. Resümee.', 
    'Quiz (Online-Quizzes)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende mit Grundkenntnissen der SDGs'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    22, -- Fortlaufende ID
    'Dieser Kurs vermittelt die thermodynamischen und technischen Grundlagen von Biomassekraftwerken als stabilen Baustein der regenerativen Energieversorgung. Im Fokus stehen der technische Aufbau, die Abgrenzung zu anderen regenerativen Energieträgern sowie die spezifischen Fähigkeiten zur Kraft-Wärme-Kopplung und Bereitstellung von Regelenergie.', 
    'Nach Abschluss können die Lernenden Biomasse definieren und die Funktionsweise sowie Hauptkomponenten eines Kraftwerks darstellen. Sie verstehen thermodynamische Grundlagen (Clausius-Rankine-Prozess), können Wirkungsgrade bestimmen und die Mechanismen der Kraft-Wärme-Kopplung sowie der Regelenergie erläutern und in das zukünftige Energiesystem einordnen.', 
    ARRAY['Thermodynamik', 'Energietechnik', 'Wirkungsgradanalyse', 'Prozessmodellierung', 'Systemintegration'], 
    '1. Identifikation und Life Cycle von Biomasse; 2. Thermodynamische Grundlagen (Clausius-Rankine-Prozess im T,s- und h,s-Diagramm); 3. Hauptkomponenten und Wirkungsgradbestimmung; 4. Grundzüge der Kraft-Wärme-Kopplung; 5. Mechanismen zur Bereitstellung von Regelenergie; 6. Wirtschaftlichkeit und Einfluss des EEG.', 
    'Quiz (Kapiteltests und Abschlusstest)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    23, -- Fortlaufende ID
    'Dieser Kurs behandelt die Herstellung flüssiger Kraftstoffe und Energieträger aus erneuerbarem Strom (Power-to-Liquid). Im Fokus stehen thermo-chemische und elektro-chemische Prozesse, die Untersuchung vielversprechender Prozessrouten sowie die Integration dieser Technologien in das zukünftige Energiesystem.', 
    'Nach erfolgreichem Abschluss können die Lernenden die Produktion von Kraftstoffen aus Strom funktional erläutern und den Bedarf an PtL-Produkten begründen. Sie sind in der Lage, Prozesse zur Herstellung von Wasserstoff und Kohlenstoff zu benennen und zu analysieren sowie verschiedene Anwendungsfälle hinsichtlich ihrer Vor- und Nachteile zu bewerten.', 
    ARRAY['Power-to-Liquid-Technologie', 'Synthesechemie', 'Sektorenkopplung', 'Prozessanalyse', 'Energiesystemintegration'], 
    '1. Überblick und Abgrenzung PtL; 2. Bereitstellung der Rohstoffe (Wasserstoff und CO2); 3. Synthese und Herstellung flüssiger Energieträger; 4. Anwendungsbereiche sowie Analyse von Vor- und Nachteilen.', 
    'Quiz', -- Basierend auf dem Format als Online-Selbstlernangebot
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    24, -- Fortlaufende ID
    'Dieser Grundlagenkurs bietet einen umfassenden Überblick über das SDG 13. Er behandelt zentrale Fragen der Klimaanpassung, politische Klimaschutzinstrumente, Konzepte der Klimagerechtigkeit sowie spezifische Maßnahmen im Energie- und Verkehrssektor. Auch rechtliche Rahmenbedingungen und die Bedeutung lokalen Handelns (Local Action) werden thematisiert.', 
    'Die Studierenden können Klimaanpassung definieren, Klimarisiken erläutern und politische Instrumente (wie das europäische Emissionshandelssystem) analysieren. Sie sind in der Lage, Gerechtigkeitsaspekte im Klimakontext kritisch zu bewerten, Dekarbonisierungsoptionen für den Energie- und Verkehrssektor zu skizzieren sowie rechtliche Rahmenbedingungen und Konzepte der urbanen Klimaresilienz einzuordnen.', 
    ARRAY['Klimaschutzrecht', 'Emissionshandel', 'Dekarbonisierungsstrategien', 'Klimagerechtigkeit', 'Politikanalyse', 'Urbane Klimaresilienz'], 
    '1. Einführung in die Klimaanpassung; 2. Extremereignisse (Fallbeispiel Ahrtal); 3. Preis- und regelungsbasierte Emissionsberechnung; 4. Klimagerechtigkeit; 5. Klimaschutz im Energiesektor; 6. Klimaschutz im Verkehr; 7. Local Action (Lokales Handeln & Anpassung); 8. Rechtliche Aspekte von Klimaschutz und -anpassung.', 
    'Quiz (Quizfragen und Freitextaufgaben)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen (Grundlagenkurs)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    25, -- Fortlaufende ID
    'Dieser Kurs beleuchtet die zentrale Rolle von SDG 9 für die globale Entwicklung. Im Fokus stehen der Aufbau widerstandsfähiger (resilienter) Infrastrukturen, die Förderung nachhaltiger Industrialisierung und die Bedeutung technologischer Innovationen. Es wird analysiert, wie diese Faktoren zur Krisenfestigkeit von Wirtschaftssystemen beitragen und welche Rolle grüne Infrastruktur sowie Technologietransfer beim Wiederaufbau spielen.', 
    'Die Absolvierenden kennen die Schwerpunkte und Unterziele des SDG 9 und können technologiebezogene Aspekte in diesen Kontext einordnen. Sie sind in der Lage, Verknüpfungen zu benachbarten SDGs herzustellen, Ansätze in Industriepolitiken hinsichtlich ihrer Nachhaltigkeit zu bewerten und zukünftige Innovationsfelder für eine nachhaltige Infrastruktur zu identifizieren.', 
    ARRAY['Innovationsmanagement', 'Infrastrukturanalyse', 'Industriepolitische Bewertung', 'Systemisches Denken', 'Nachhaltigkeitsmanagement'], 
    'Der Kurs orientiert sich an den drei Säulen des SDG 9: 1. Widerstandsfähige Infrastruktur (Resilienz und Netze); 2. Nachhaltige Industrialisierung (Ressourcenschonung und KMU-Förderung); 3. Innovation und Technologietransfer. Zudem werden globale Lieferketten und Konzepte der grünen Infrastruktur behandelt.', 
    'Quiz und Pitch (Ideenwettbewerb)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    26, -- Fortlaufende ID
    'Städte verursachen weltweit rund 70 Prozent der CO2-Emissionen. Dieser Kurs vermittelt vertiefte Kenntnisse über den klimagerechten Umbau urbaner Räume. Im Fokus stehen nachhaltige Transformationen in den Bereichen Mobilität, Energie und Architektur sowie Strategien zur Klimaanpassung im städtebaulichen Entwurf.', 
    'Die Lernenden verstehen den Einfluss von Städten auf den Klimawandel und können Konzepte für nachhaltige Mobilität sowie Maßnahmen zur Verbesserung des Stadtklimas (Schutz vor Überhitzung und Starkregen) erläutern. Sie lernen Wege zur Dekarbonisierung des Bausektors kennen und wie die städtische Energieerzeugung vollständig auf erneuerbare Energien umgestellt werden kann.', 
    ARRAY['Nachhaltiger Städtebau', 'Klimaanpassungsstrategien', 'Urbane Energiewende', 'Dekarbonisierung im Bauwesen', 'Transformationsplanung'], 
    'Der Kurs ist in vier Hauptthemen unterteilt: 1. Mobilität (Verkehrswende und neue Mobilität); 2. Stadtklima (Green Planning, Wassersensible Stadt, Stadtbegrünung); 3. Energie (Energieeffizienz und erneuerbare Energien); 4. Architektur (Zirkularität und Graue Energie).', 
    'Quiz (Abschlusstests am Ende der vier Hauptthemen)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    27, -- Fortlaufende ID
    'Dieser Kurs vermittelt ein tiefgreifendes Verständnis für die praktische Umsetzung klimasensitiven Bauens im Einklang mit SDG 11. Er schärft den Blick für architektonische Entwurfsprozesse und bauphysikalische Konzepte, um Gebäude und Quartiere optimal an ihre klimatischen Umgebungsbedingungen anzupassen und passive Strategien zur Steigerung der Energieeffizienz zu nutzen.', 
    'Nach Abschluss können die Studierenden die Auswirkungen des Gebäudesektors auf die planetaren Belastungsgrenzen benennen und Umgebungseinflüsse wie solare Strahlung und Wind für die Energieeffizienz nutzen. Sie sind in der Lage, bauphysikalische Grundlagen mit architektonischen Entwürfen zu verschränken sowie standort-, gebäude- und bauteilspezifische Entwurfsprinzipien (wie Speicher- und Dämmeffekte) praktisch anzuwenden.', 
    ARRAY['Klimasensitives Entwerfen', 'Bauphysik', 'Passive Energiestrategien', 'Ressourceneffizienz', 'Nachhaltige Architektur', 'Standortanalyse'], 
    '1. Probleme und Chancen (Klimawandel & Gebäudesektor); 2. Natürliche Ressourcen und Phänomene (Klimafaktoren & energetische Potenziale); 3. Thermische Grundsätze passiver Strategien (Gewinnungs-, Speicher- und Dämmeffekte); 4. Standort- und gebäudespezifische Entwurfsprinzipien (Kubatur, Geometrie, Zonierung); 5. Bauteilspezifische Entwurfsprinzipien (Speichern, Ausgleichen, Verteilen).', 
    'Quiz (Abschlusstests nach jedem Kapitel)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen (insbes. Architektur und Bauingenieurwesen)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    28, -- Fortlaufende ID
    'Dieses Modul befasst sich mit der globalen Bedeutung von SDG 6: Sauberes Wasser und Sanitäreinrichtungen. Der Kurs vermittelt Kenntnisse über den nachhaltigen Umgang mit Wasserressourcen, die Verbesserung der Wasserqualität und den universellen Zugang zu Sanitärversorgung, insbesondere vor dem Hintergrund des Klimawandels und notwendiger Infrastrukturinvestitionen.', 
    'Die Lernenden kennen die globalen Wasseranteile und verstehen gesellschaftliche Nutzungsansprüche. Sie können den persönlichen Wasserfußabdruck analysieren, die Ziele und Kennzahlen von SDG 6 einordnen und das Prinzip des integrierten Monitorings sowie das „Wedding Cake“-Modell der Nachhaltigkeit anwenden. Zudem erlernen sie die eigenständige Recherche und Visualisierung von Berichtsdaten.', 
    ARRAY['Wasserfußabdruck-Analyse', 'Datenrecherche und -visualisierung (Excel)', 'Systemisches Denken', 'Nachhaltigkeitsbewertung', 'Ressourcenmanagement'], 
    'I: Schritte zum Wasserexperten; II: Globale Wasserperspektive; III: Ziele des SDG 6; IV: Aktueller Status; V: Die UN und Wasser; VI: Sichtweisen auf Nachhaltigkeit (Wedding Cake); VII: Datenquellen zu SDG 6; VIII: Daten recherchieren und visualisieren; IX: UN Wasserkonferenz und Berichterstattung.', 
    'Projektarbeit (Datenrecherche und Excel-Visualisierung)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen (Grundlagenkurs)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    29, -- Fortlaufende ID
    'Die PtX-Lab-Challenge ist ein technologieförderndes Service-Learning-Projekt in Kooperation mit dem PtX Lab Lausitz (SDG 9 & 7). Als „Change Agents“ gestalten die Teilnehmenden kollaborativ individuelle Projekte in den Bereichen Strategie oder operative Tätigkeit. Der Kurs verbindet theoretisches Wissen über die Wasserstoffwirtschaft mit bürgerschaftlichem Engagement und beruflicher Reflexion.', 
    'Nach Abschluss des Moduls können die Teilnehmenden unkonventionelle Ideen für nachhaltigkeitsbezogene Probleme entwickeln und ihr Fachwissen in spezifischen SDG-7- und SDG-9-Settings anwenden. Sie sind in der Lage, als Change Agents zu agieren, ihre Erfahrungen in beruflichen Kontexten zu reflektieren sowie Chancen und Risiken von Freiwilligenarbeit im eigenen Studienkontext zu bewerten.', 
    ARRAY['Power-to-X-Technologien', 'Change Management', 'Interdisziplinäre Zusammenarbeit', 'Projektentwicklung', 'Stakeholder-Management', 'Nachhaltigkeitsstrategie'], 
    'Der Kurs ist als semesterbegleitendes Blended-Learning-Format aufgebaut: 1. Einführung in die Wasserstoffwirtschaft und Versorgungsketten; 2. Erarbeitung individueller Projekte (Strategie/Operation); 3. Vier Präsenzseminare zur methodischen Begleitung; 4. Vertiefung von Themen wie Kohlenstoffbindung, Investitionen und Amortisationsraten.', 
    'Projektarbeit (Service-Learning Projekt)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    30, -- Fortlaufende ID
    'Dieser Kurs bietet einen umfassenden Überblick über das SDG 3 (Gesundheit und Wohlergehen) aus globaler und nationaler Perspektive. Ein besonderer Schwerpunkt liegt auf der nachhaltigen Gestaltung des Gesundheitssektors (Green Hospital), der Anwendung der Kreislaufwirtschaft im medizinischen Bereich sowie den Chancen und Grenzen der Digitalisierung im Gesundheitswesen.', 
    'Nach Abschluss des Kurses können die Studierenden die Unterziele des SDG 3 einordnen und globale Gesundheitsherausforderungen sowie internationale Zusammenhänge verstehen. Sie sind in der Lage, Faktoren für ein nachhaltiges Gesundheitssystem zu identifizieren, lineare Wirtschaftspraktiken kritisch zu hinterfragen und die Rolle der Digitalisierung als Enabler für nachhaltige Entwicklung im Gesundheitswesen zu bewerten.', 
    ARRAY['Gesundheitsmanagement', 'Nachhaltigkeitsbewertung', 'Kreislaufwirtschaft im Gesundheitswesen', 'Globale Gesundheitspolitik', 'Digitale Transformation'], 
    '1. Einführung in das SDG 3; 2. Nachhaltige Entwicklung und SDG 3; 3. Internationale vs. Deutsche Perspektive; 4. Nachhaltigkeit im Gesundheitswesen (Green Hospital); 5. Kreislaufwirtschaft als Enabler (z. B. Abfall im OP); 6. Digitalisierung als Brücke zur nachhaltigen Entwicklung.', 
    'Quiz (Interaktive Aufgaben mit mindestens 50% Bestehensgrenze)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    31, -- Fortlaufende ID
    'Dieser Kurs verknüpft Konzepte der Bildung für Nachhaltige Entwicklung (BNE) mit den Potenzialen digitaler Medien. Er thematisiert Nachhaltigkeit als Querschnittsaufgabe der Bildungspraxis und zeigt auf, wie digitale Lösungsansätze genutzt werden können, um den Wandel hin zu einer nachhaltigen Entwicklung aktiv mitzugestalten und insbesondere junge Zielgruppen effektiv zu erreichen.', 
    'Die Absolvierenden können zentrale Begriffe und Konzepte der BNE sowie der digitalen Bildung sicher einordnen und handlungsorientiert anwenden. Sie sind in der Lage, eigenständige Konzepte für die digitale Vermittlung von Nachhaltigkeitsthemen zu entwickeln und diese in der Bildungspraxis (z. B. durch Erklärvideos) umzusetzen.', 
    ARRAY['Bildung für Nachhaltige Entwicklung (BNE)', 'Digitale Mediendidaktik', 'Konzeptionsfähigkeit', 'Medienkompetenz', 'Pädagogische Transformationsgestaltung'], 
    '1. Nachhaltigkeit als Querschnittsaufgabe für die Bildungspraxis; 2. Grundlagen der Bildung für nachhaltige Entwicklung (BNE); 3. Begriffe und Konzepte der Digitalen Bildung; 4. Synthese: Ansätze der digitalen BNE am Praxisbeispiel (z. B. Erklärvideos).', 
    'Quiz (Interaktive Aufgaben am Ende der Lerneinheiten)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende mit Grundkenntnissen der SDGs'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    32, -- Fortlaufende ID
    'Dieser Grundlagenkurs bietet eine umfassende Einführung in das erste UN-Nachhaltigkeitsziel (SDG 1). Er beleuchtet die Konzepte und Dimensionen von Armut, analysiert die Zusammenhänge zwischen Armut, globaler Ungleichheit und Wachstum und diskutiert Lösungsansätze sowie die Rolle von Hochschulen und Technologien bei der weltweiten Armutsüberwindung.', 
    'Nach erfolgreichem Abschluss können die Studierenden die Unterziele des SDG 1 benennen und Grundbegriffe der Armutsforschung sowie nationale und internationale politische Zielsetzungen erklären. Sie sind in der Lage, Herausforderungen zur Zielerreichung zu identifizieren, lokale Projekte der Armutsreduktion kriteriengeleitet zu beurteilen und eine reflektierte Haltung zu extremer Armut im globalen Kontext einzunehmen.', 
    ARRAY['Armutsforschung', 'Soziale Ungleichheitsanalyse', 'Politikbewertung', 'Kritische Reflexion', 'Entwicklungszusammenarbeit'], 
    '1. Einführung; 2. Überblick und Kontext zum SDG 1; 3. Konzepte und Dimensionen von Armut; 4. Armut als alltägliches Phänomen in Deutschland; 5. Globale Facetten der Armut; 6. Lösungsansätze; 7. Abschluss.', 
    'Quiz (Kleine Aufgaben und Reflexionsformate)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen (Grundlagenkurs)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    33, -- Fortlaufende ID
    'Dieser Vertiefungskurs vermittelt die methodischen Grundlagen zur ökonomischen und ökologischen Bewertung von Technologien im Kontext von SDG 7. Behandelt werden statische und dynamische Verfahren der Wirtschaftlichkeitsrechnung sowie die systematische Ökobilanzierung (Life Cycle Assessment). Die theoretischen Konzepte werden direkt auf moderne Energietechnologien wie Windkraft- und Power-to-Liquid-Anlagen angewendet.', 
    'Nach erfolgreichem Abschluss können die Lernenden Wirtschaftlichkeitsrechnungen durchführen und den Aufbau einer Ökobilanzierung nachvollziehen. Sie sind in der Lage, Fachbegriffe wie Bilanzgrenzen, Zeitreihen, Lernkurven und Allokation im Kontext der Technologiebewertung zu erläutern und die erlernten Methoden auf reale Fallbeispiele anzuwenden, um deren ökonomische und ökologische Tragfähigkeit zu beurteilen.', 
    ARRAY['Wirtschaftlichkeitsrechnung', 'Ökobilanzierung (LCA)', 'Technologiebewertung', 'Systemanalyse', 'Nachhaltigkeits-Assessment'], 
    '1. Ökonomische Bewertung: Statische und dynamische Methoden der Wirtschaftlichkeitsrechnung; 2. Ökologische Bewertung: Methodik der Ökobilanzierung und Definition von Rahmenbedingungen; 3. Anwendung & Assessment: Praktische Übungen zur Bewertung von Windkraft- sowie Power-to-Liquid-Anlagen.', 
    'Quiz und Fallstudien (Abschließende Übungen zum Assessment)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende mit Grundkenntnissen der SDGs (Vertiefungsniveau)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    34, -- Fortlaufende ID
    'Dieser Vertiefungskurs fokussiert sich auf die Offshore-Windenergienutzung. Er vermittelt sowohl die physikalischen und technischen Grundlagen von Windenergieanlagen (WEA) als auch ein detailliertes Verständnis der Projektphasen eines Offshore-Windparks. Dabei werden technische Komponenten, die Netzanbindung sowie ökologische Auswirkungen über den gesamten Lebenszyklus analysiert.', 
    'Nach erfolgreichem Abschluss können die Lernenden die physikalischen Prinzipien der Windenergienutzung darstellen und die technischen Komponenten einer Offshore-Anlage benennen. Sie sind in der Lage, den gesamten Lebenszyklus eines Windparks – von Planung und Installation über Betrieb und Wartung bis zum Rückbau – zu skizzieren, Aspekte der Netzanbindung zu erläutern und Umweltauswirkungen fachgerecht einzuschätzen.', 
    ARRAY['Offshore-Windtechnologie', 'Projektmanagement (Energiesektor)', 'Umweltverträglichkeitsprüfung', 'Physik der Windenergie', 'Netzintegration'], 
    '1. Einführung: Grundlagen, aktueller Stand und Ausblick; 2. Technische Grundlagen: Physik, Aufbau, Komponenten und Funktionsweise von WEA; 3. Projektphasen: Planung, Bau, Betrieb, Wartung und Rückbau eines Windparks; 4. Zusammenfassung und ökologische Bilanzierung.', 
    'Quiz (Wissenstests „Anwendung des Erlernten“ nach jedem Kapitel)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende mit Grundkenntnissen der SDGs (Vertiefungsniveau)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    35, -- Fortlaufende ID
    'Dieser Grundlagenkurs führt in das SDG 4 (Hochwertige Bildung) ein und beleuchtet aktuelle globale sowie nationale Entwicklungen, insbesondere in Deutschland. Der Kurs thematisiert die Auswirkungen der Covid-19-Pandemie auf Bildungssysteme, definiert Qualitätsmerkmale von Bildung und untersucht die Potenziale technologischer Lösungsansätze zur Förderung von Inklusion und Chancengleichheit.', 
    'Nach erfolgreichem Abschluss können die Studierenden die Unterziele und Maßnahmen des SDG 4 benennen sowie Konzepte wie Inklusion und Chancengleichheit im Bildungskontext erläutern. Sie sind in der Lage, internationale und nationale Bildungsentwicklungen zu beurteilen, Herausforderungen der Zielerreichung zu erklären und eine reflektierte Haltung zu eigenen und gesellschaftlichen Bildungsprozessen einzunehmen.', 
    ARRAY['Inklusion & Diversität', 'Bildungssystemanalyse', 'Chancengerechtigkeit', 'Digitale Bildungskompetenz', 'Kritische Reflexion'], 
    'Der Kurs ist modular aufgebaut und deckt folgende Bereiche ab: 1. Einführung in das SDG 4; 2. Historische und aktuelle Entwicklungen (international/national); 3. Inklusion und Bildungsungleichheiten in Deutschland; 4. Technologische Lösungsansätze für hochwertige Bildung; 5. Reflexion eigener Bildungserfahrungen.', 
    'Quiz (Abschlusstests in jedem Abschnitt und finale Abschlussfragen)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen (Grundlagenkurs ohne Voraussetzungen)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    36, -- Fortlaufende ID
    'Dieser Vertiefungskurs bietet einen detaillierten Einblick in den Aufbau und die Funktion von Photovoltaikanlagen (PV). Behandelt werden technische Komponenten wie Solarzellen, Wechselrichter und Batteriespeicher sowie die wirtschaftlichen, rechtlichen und finanziellen Aspekte von der Planung bis zur Inbetriebnahme. Ein besonderer Fokus liegt auf der praktischen Dimensionierung einer PV-Anlage für Privathaushalte.', 
    'Nach erfolgreichem Abschluss können die Studierenden die Funktionsweise einer PV-Anlage darstellen, technische Komponenten begründet auswählen und elektrische Kenngrößen (Strom, Leistung, Energie) berechnen. Sie sind in der Lage, Ertrags- und Wirtschaftlichkeitsanalysen durchzuführen, steuerliche und rechtliche Rahmenbedingungen zu bewerten sowie Stärken und Schwächen verschiedener Systemlösungen zu analysieren.', 
    ARRAY['Photovoltaik-Technik', 'Dimensionierung von Energiesystemen', 'Wirtschaftlichkeitsrechnung', 'Ertragsanalyse', 'Energierecht', 'Projektplanung'], 
    '1. PV-Anlagen-Überblick; 2. Solarzellen und -module (Stromerzeugung aus Licht); 3. Wechselrichter; 4. Netzanbindung (Normen und Rechtsvorschriften); 5. Batterie- und Speichersysteme; 6. Ertragsberechnung und Wirtschaftlichkeitsbetrachtung; 7. Steuerrechtliche Behandlung von PV-Anlagen.', 
    'Quiz (Aktivierende Fragen und Aufgaben am Ende jeder Lektion)', 
    true, 
    ARRAY['Online-Studienbuch (in den meisten Universitätsbibliotheken verfügbar)'],
    'Studierende mit Grundkenntnissen der SDGs (Vertiefungsniveau)'
);

INSERT INTO module_details (
    module_id, 
    abstract, 
    learning_outcomes, 
    competencies, 
    content_structure, 
    exam_type, 
    is_certificate_eligible, 
    literature, 
    target_group
) VALUES (
    37, -- Fortlaufende ID
    'Dieser Grundlagenkurs führt in die technischen und wirtschaftlichen Aspekte der Energiewende im Kontext von SDG 7 ein. Behandelt werden der Umstieg von fossilen Brennstoffen auf regenerative Energieträger (Wind, Sonne, Wasser, Biomasse), die technischen Herausforderungen der Netzinfrastruktur sowie Fragen der Bezahlbarkeit und Versorgungssicherheit.', 
    'Die Teilnehmenden sind nach Abschluss in der Lage, die Energieziele der UN und der Bundesregierung zu benennen, Grundbegriffe der Elektrotechnik zu erklären und ihren eigenen Strombedarf sowie regionale Energiekonzepte zu analysieren. Sie können Verfahren der Energiewandlung und -übertragung beurteilen und eine reflektierte Haltung zur nachhaltigen Energieerzeugung einnehmen.', 
    ARRAY['Energietechnik-Grundlagen', 'Analyse von Energiekonzepten', 'Sektorenkopplung', 'Regenerative Energiewandlung', 'Strategiebewertung der Energiewende'], 
    'Der Kurs umfasst 10 Lektionen: 1. Ziele (UN/BRD); 2. Grundbegriffe Elektro- & Energietechnik; 3. Analyse privater Stromnutzung; 4. Regionale Energiekonzepte; 5. Strategien der Bundesregierung; 6.-8. Expertengespräche (Regenerative Energie, Vernetzung/Speicherung, Verkopplung von Elektro- & Wärmeenergie); 9. Chancen & Herausforderungen; 10. Abschluss.', 
    'Quiz (Interaktive Aufgaben, Anklickfragen und Freitextfelder)', 
    true, 
    NULL, -- Keine spezifische Literaturliste im Text angegeben
    'Studierende aller Fachrichtungen (Grundlagenkurs)'
);