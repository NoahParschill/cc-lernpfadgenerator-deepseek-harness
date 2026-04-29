-- Detail-Inserts für die ersten 5 Module

-- 1. Namibia and Germany: The Case of Green Hydrogen
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-CH-NAM'),
    'Dieser Kurs untersucht die Potenziale und Herausforderungen der grünen Wasserstoffproduktion in Namibia im Kontext globaler Nachhaltigkeitsziele.',
    'Studierende können die technischen Grundlagen der Wasserstoffelektrolyse erklären und die sozio-ökonomischen Auswirkungen auf Partnerländer kritisch bewerten.',
    ARRAY['Systemdenken', 'Interkulturelle Kompetenz', 'Technikfolgenabschätzung'],
    '1. Einführung in die Wasserstoffwirtschaft; 2. Länderfokus Namibia; 3. Nachhaltigkeitskriterien; 4. Service Learning Projekt.',
    'Projektbericht und Präsentation',
    'Studierende aller Fachrichtungen mit Interesse an Energiewende und internationaler Zusammenarbeit'
);

-- 2. Flexibilisierung des Studiums
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG4-CH-FLEX'),
    'Ein innovatives Format zur Mitgestaltung moderner Hochschullehre unter Berücksichtigung individueller Lernpfade.',
    'Die Teilnehmenden entwickeln Konzepte zur zeitlichen und inhaltlichen Flexibilisierung von Studiengängen.',
    ARRAY['Selbstorganisation', 'Curriculum-Design', 'Kritisches Denken'],
    '1. Status Quo der Hochschullehre; 2. Best Practices der Flexibilisierung; 3. Co-Creation Workshop.',
    'Konzeptpapier',
    'Studierende, die sich für Hochschuldidaktik und Bildungsgerechtigkeit engagieren'
);

-- 3. Campus Grün
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-CH-CG'),
    'Praxisorientiertes Service-Learning Projekt zur ökologischen Umgestaltung des Hochschulcampus.',
    'Studierende planen und implementieren konkrete Maßnahmen zur Steigerung der Biodiversität und Aufenthaltsqualität auf dem Campus.',
    ARRAY['Projektmanagement', 'Ökologische Bewertung', 'Teamarbeit'],
    '1. Grundlagen der Campus-Ökologie; 2. Bestandsaufnahme; 3. Maßnahmenplanung; 4. Praktische Umsetzung.',
    'Dokumentation der Umsetzung',
    'Alle Campus-Mitglieder, besonders geeignet für Stadtplanung und Umweltwissenschaften'
);

-- 4. (Un)Just Cities
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-UJC'),
    'Analyse von Ungerechtigkeiten in städtischen Räumen, von Gentrifizierung bis hin zum ungleichen Zugang zu grünem Raum.',
    'Absolventen erkennen die Mechanismen räumlicher Exklusion und können Strategien für eine gerechtere Stadtentwicklung diskutieren.',
    ARRAY['Soziale Analyse', 'Ethische Reflexion', 'Urbane Resilienz'],
    '1. Theorien der Gerechtigkeit; 2. Geografien der Ungleichheit; 3. Fallstudien weltweit; 4. Partizipative Lösungsansätze.',
    'E-Prüfung / Online-Quiz',
    'Vertiefung für Studierende der Architektur, Soziologie und Geographie'
);

-- 5. Leben unter Wasser
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG14-G-LUW'),
    'Grundlagenkurs zum Schutz und zur nachhaltigen Nutzung der Ozeane und Meeresressourcen.',
    'Teilnehmende verstehen die Rolle der Ozeane für das Weltklima und die Bedrohungen durch Überfischung und Verschmutzung.',
    ARRAY['Naturwissenschaftliche Grundlagen', 'Umweltethik', 'Politikverständnis'],
    '1. Marine Ökosysteme; 2. Anthropogene Einflüsse; 3. Meeresschutzgebiete; 4. Internationales Seerecht.',
    'Abschlussquiz',
    'Grundlagenmodul für alle Interessierten'
);

-- Detail-Inserts für die Module 6 bis 10

-- 6. Ungerechte Städte
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-UGS'),
    'Untersuchung der sozialen Spaltung in Städten und der Mechanismen, die zu ungleichen Lebensbedingungen führen.',
    'Teilnehmende verstehen die Konzepte der sozialen Gerechtigkeit im urbanen Kontext und können städtebauliche Maßnahmen kritisch hinterfragen.',
    ARRAY['Kritische Analyse', 'Soziale Empathie', 'Stadtsoziologie'],
    '1. Definition urbaner Gerechtigkeit; 2. Segregation und Gentrifizierung; 3. Fallbeispiele; 4. Politische Lösungsansätze.',
    'Online-Quiz / Hausarbeit',
    'Studierende der Geographie, Soziologie und Stadtplanung'
);

-- 7. Lärmschutz
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-LAE'),
    'Vermittlung technischer und planerischer Grundlagen zur Reduzierung von Umgebungslärm in Städten.',
    'Studierende lernen Methoden der Lärmmessung kennen und können Lärmminderungspläne sowie bauliche Schutzmaßnahmen bewerten.',
    ARRAY['Technisches Verständnis', 'Planungskompetenz', 'Gesundheitsschutz'],
    '1. Physikalische Grundlagen des Schalls; 2. Lärmquellen in der Stadt; 3. Rechtliche Rahmenbedingungen; 4. Praktische Lärmschutzmaßnahmen.',
    'Abschlussquiz',
    'Angehende Ingenieure, Stadtplaner und Umweltwissenschaftler'
);

-- 8. Einführung Nachhaltigkeit & Technologie
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG0-E-ENT'),
    'Ein interdisziplinärer Überblick über das Zusammenspiel von technologischem Fortschritt und nachhaltiger Entwicklung.',
    'Die Lernenden können die Auswirkungen neuer Technologien auf die 17 SDGs einschätzen und Zielkonflikte identifizieren.',
    ARRAY['Ganzheitliches Denken', 'Technikfolgenabschätzung', 'Ethische Reflexion'],
    '1. Geschichte der Nachhaltigkeit; 2. Rolle der Technik; 3. Die 17 SDGs im Überblick; 4. Verantwortung in Wissenschaft und Industrie.',
    'E-Test',
    'Einführungskurs für alle Fachrichtungen, besonders für Erstsemester empfohlen'
);

-- 9. Nachhaltige Stadtentwicklung durch digitale Planungstools
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-DPT'),
    'Einsatz von digitalen Werkzeugen wie GIS und Simulationssoftware für eine ressourceneffiziente Stadtplanung.',
    'Studierende sind in der Lage, digitale Datenmodelle zur Analyse von Wärmeinseleffekten oder Verkehrsströmen zu nutzen.',
    ARRAY['Digitale Souveränität', 'Datenanalyse', 'Integrierte Planung'],
    '1. Einführung in digitale Planungsmethoden; 2. Datenquellen und Sensorik; 3. Simulationswerkzeuge; 4. Smart City Konzepte.',
    'Projektarbeit',
    'Fortgeschrittene Studierende im Bereich Architektur, Bauingenieurwesen und Informatik'
);

-- 10. Nachhaltige Städte und Gemeinden
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-G-NSG'),
    'Grundlagenkurs zu den Kernzielen von SDG 11: Inklusion, Sicherheit, Resilienz und Nachhaltigkeit von Städten.',
    'Teilnehmende erwerben ein fundiertes Wissen über die globalen Indikatoren für nachhaltiges urbanes Leben.',
    ARRAY['Grundlagenwissen Nachhaltigkeit', 'Indikatorenbewertung', 'Strategische Planung'],
    '1. Urbanisierungstrends weltweit; 2. Kernelemente des SDG 11; 3. Messung von Nachhaltigkeit; 4. Best Practices erfolgreicher Städte.',
    'Klausurersatzleistung / Portfolio',
    'Grundlagenmodul für alle Studierenden des SDG-Campus'
);

-- Detail-Inserts für die Module 11 bis 15

-- 11. Neue Mobilitätsformen
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-NMF'),
    'Untersuchung innovativer Mobilitätskonzepte wie Sharing-Economy, Elektromobilität und autonomes Fahren im urbanen Raum.',
    'Studierende können neue Mobilitätsformen hinsichtlich ihrer ökologischen und sozialen Nachhaltigkeit bewerten.',
    ARRAY['Innovationsmanagement', 'Verkehrsplanung', 'Nachhaltigkeitsbewertung'],
    '1. Status Quo des Verkehrs; 2. Sharing & Pooling; 3. Elektrifizierung; 4. Autonome Systeme; 5. Vernetzte Mobilität.',
    'Online-Abschlussquiz',
    'Studierende der Verkehrsplanung, Logistik und Umweltwissenschaften'
);

-- 12. Mobility and Transport in the Sustainable City
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-MTSC'),
    'Englischsprachiges Modul zur Rolle von Transport und Mobilität für die Erreichung der Klimaziele in Städten.',
    'Participants understand the intersection of urban design and transport planning in an international context.',
    ARRAY['International Communication', 'Urban Integration', 'Strategic Thinking'],
    '1. Urban Form and Transport; 2. Public Transit Systems; 3. Active Mobility; 4. Policy Frameworks.',
    'Portfolio / E-Exam',
    'Interdisziplinär interessierte Studierende, internationale Studierende'
);

-- 13. ETC-Challenge
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-G-ETC'),
    'Praxisnahe Herausforderung zur Energiewende (Energy Transition Challenge) im Bereich erneuerbare Energien.',
    'Teilnehmende entwickeln kreative Lösungen für reale Problemstellungen der Energiewende in Zusammenarbeit mit Partnern.',
    ARRAY['Problemlösungskompetenz', 'Kreativität', 'Interdisziplinäre Kooperation'],
    '1. Einführung Challenge-Setting; 2. Recherche & Analyse; 3. Ideengenerierung; 4. Prototyping/Konzeption.',
    'Präsentation der Ergebnisse',
    'Studierende mit Interesse an praktischer Projektarbeit und Energietechnik'
);

-- 14. Wie entsteht Biogas?
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-V-BIO'),
    'Technische Einführung in die Prozesse der anaeroben Vergärung und die Nutzung von Biomasse zur Energiegewinnung.',
    'Studierende verstehen die biochemischen Phasen der Biogasbildung und die technischen Komponenten einer Biogasanlage.',
    ARRAY['Verfahrenstechnik', 'Biochemisches Grundwissen', 'Ressourceneffizienz'],
    '1. Biologische Grundlagen; 2. Substrate; 3. Anlagentechnik; 4. Gasaufbereitung und Verwertung.',
    'Technisches Abschlussquiz',
    'Studierende der Bioverfahrenstechnik, Agrarwissenschaften und Energietechnik'
);

-- 15. Social Sustainability
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG16-V-SS'),
    'Vertiefung in die oft vernachlässigte soziale Dimension der Nachhaltigkeit, inklusive Gerechtigkeit und Teilhabe.',
    'Absolventen können soziale Nachhaltigkeit definieren und Messinstrumente für gesellschaftliche Wohlfahrt anwenden.',
    ARRAY['Ethisches Urteilsvermögen', 'Soziale Verantwortung', 'Indikatorenentwicklung'],
    '1. Konzepte sozialer Nachhaltigkeit; 2. Menschenrechte & Arbeit; 3. Diversität & Inklusion; 4. Messung sozialer Ziele.',
    'Hausarbeit oder Reflexionsbericht',
    'Studierende der Geistes- und Sozialwissenschaften sowie Wirtschaftsethik'
);

-- Detail-Inserts für die Module 16 bis 20

-- 16. Challenge - Collaborative Ideation
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG4-CH-COL'),
    'Ein interdisziplinäres Workshop-Format zur gemeinsamen Ideenentwicklung für Nachhaltigkeitsherausforderungen.',
    'Teilnehmende erlernen Methoden des Design Thinking und der kooperativen Problemlösung, um innovative Lösungsansätze zu generieren.',
    ARRAY['Kreativitätstechniken', 'Moderationskompetenz', 'Interdisziplinäres Arbeiten'],
    '1. Einführung in Ideation-Methoden; 2. Problem Framing; 3. Brainstorming & Brainwriting; 4. Prototyping von Ideen.',
    'Präsentation der Gruppenergebnisse',
    'Studierende aller Fachrichtungen, die Lust auf Innovation und Teamarbeit haben'
);

-- 17. Mobilität und Verkehr der nachhaltigen Stadt
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-MVN'),
    'Vertiefung in die Planung und Gestaltung nachhaltiger Verkehrssysteme in urbanen Ballungsräumen.',
    'Studierende können die Auswirkungen verschiedener Verkehrsträger auf die Stadtstruktur und die Umwelt quantifizieren und bewerten.',
    ARRAY['Verkehrssystemanalyse', 'Nachhaltige Stadtplanung', 'Klimaschutzstrategien'],
    '1. Stadt- und Verkehrsstruktur; 2. ÖPNV-Priorisierung; 3. Förderung des Fuß- und Radverkehrs; 4. Integrierte Mobilitätskonzepte.',
    'Online-Fachprüfung / Quiz',
    'Studierende des Bauingenieurwesens, der Stadtplanung und Umwelttechnik'
);

-- 18. Weniger Ungleichheiten
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG10-G-WUNG'),
    'Grundlagenkurs zum SDG 10: Analyse globaler und nationaler Ungleichheiten sowie Strategien zu deren Reduzierung.',
    'Die Teilnehmenden verstehen die Ursachen ökonomischer und sozialer Ungleichheit und kennen politische Instrumente zur Förderung von Inklusion.',
    ARRAY['Sozioökonomische Analyse', 'Globales Verantwortungsbewusstsein', 'Politisches Verständnis'],
    '1. Messung von Ungleichheit (Gini-Koeffizient); 2. Chancen- vs. Ergebnisgleichheit; 3. Globale Nord-Süd-Beziehungen; 4. Inklusionsstrategien.',
    'Abschlussquiz / Portfolio',
    'Grundlagenmodul für alle Studierenden, besonders Geistes- und Wirtschaftswissenschaften'
);

-- 19. Campus Acker
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-CH-CA'),
    'Praktisches Service-Learning Projekt zum Aufbau und zur Pflege einer landwirtschaftlichen Fläche direkt auf dem Campus.',
    'Studierende erwerben Wissen über ökologischen Gartenbau, Biodiversität und lokale Ernährungssysteme durch direktes Handeln.',
    ARRAY['Gärtnerisches Fachwissen', 'Projektorganisation', 'Ökologische Bildung'],
    '1. Grundlagen des ökologischen Anbaus; 2. Beetplanung und Fruchtfolge; 3. Praktische Ackerarbeit; 4. Ernte und Verwertung.',
    'Praxisbericht und Dokumentation',
    'Alle Campus-Mitglieder mit Interesse an Urban Gardening und Nachhaltigkeit zum Anfassen'
);

-- 20. Blau-grüne Infrastrukturen
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-BGI'),
    'Kombination von Wassermanagement (blau) und Vegetation (grün) zur Steigerung der urbanen Lebensqualität und Klimaresilienz.',
    'Absolventen können Konzepte wie die "Schwammstadt" planen und die Synergien zwischen Regenwasserbewirtschaftung und Stadtgrün nutzen.',
    ARRAY['Klimaanpassungsplanung', 'Hydrologisches Grundverständnis', 'Integrierte Stadtgestaltung'],
    '1. Das Konzept der Schwammstadt; 2. Dach- und Fassadenbegrünung; 3. Regenrückhaltung und Versickerung; 4. Ökosystemdienstleistungen.',
    'E-Prüfung / Fallstudienanalyse',
    'Studierende der Architektur, Landschaftsplanung und Wasserwirtschaft'
);

-- Detail-Inserts für die Module 21 bis 25

-- 21. Green Hydrogen for Clean Energy
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-V-GHCE'),
    'Vertiefung in die Erzeugung, Speicherung und den Transport von grünem Wasserstoff als Schlüsselelement der Dekarbonisierung.',
    'Teilnehmende können verschiedene Elektrolyseverfahren vergleichen und die gesamte Wertschöpfungskette einer Wasserstoffwirtschaft analysieren.',
    ARRAY['Sektorenkopplung', 'Energiesystemanalyse', 'Technische Bewertung'],
    '1. Grundlagen der Elektrolyse; 2. Speichertechnologien; 3. Transportinfrastruktur; 4. Wirtschaftlichkeit und Sicherheitsaspekte.',
    'E-Prüfung / Technisches Quiz',
    'Studierende der Energietechnik, Chemie und Verfahrenstechnik'
);

-- 22. Biomassekraftwerke
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-V-BMK'),
    'Technische Analyse der energetischen Nutzung von Biomasse durch Verbrennung, Vergasung und Pyrolyse.',
    'Studierende verstehen die Funktionsweise von Biomassekraftwerken und können die ökologischen Auswirkungen der Biomasse-Nutzung kritisch hinterfragen.',
    ARRAY['Thermodynamik', 'Ressourcenmanagement', 'Ökobilanzierung'],
    '1. Biogene Brennstoffe; 2. Feuerungssysteme; 3. Dampferzeuger; 4. Abgasreinigung; 5. Nachhaltigkeitskriterien für Biomasse.',
    'Klausurersatzleistung',
    'Studierende des Maschinenbaus, der Umwelttechnik und Energiewirtschaft'
);

-- 23. Energiewandlung am Beispiel von Power-to-liquid
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-V-PTL'),
    'Untersuchung der chemischen Prozesse zur Herstellung flüssiger Kraftstoffe aus regenerativem Strom und CO2.',
    'Absolventen verstehen die Fischer-Tropsch-Synthese und können PtL-Verfahren hinsichtlich ihrer Effizienz und Marktreife bewerten.',
    ARRAY['Chemische Verfahrenstechnik', 'CO2-Kreislaufwirtschaft', 'Innovationsbewertung'],
    '1. Einführung in PtX; 2. CO2-Quellen und Abscheidung; 3. Synthesegaserzeugung; 4. Kraftstoffsynthese (FT/Methanol); 5. Anwendung im Flugverkehr.',
    'Projektbericht / Fallstudie',
    'Studierende der Chemie, Luftfahrttechnik und Prozesstechnik'
);

-- 24. Maßnahmen zum Klimaschutz - SDG 13 Grundlage
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG13-G-MZK'),
    'Grundlagenkurs zu den Ursachen des Klimawandels und den globalen Strategien zur Mitigation und Adaption.',
    'Teilnehmende kennen das Pariser Abkommen und können nationale Klimaschutzpläne sowie individuelle Handlungsoptionen einordnen.',
    ARRAY['Klimakompetenz', 'Politisches Verantwortungsbewusstsein', 'Systemisches Denken'],
    '1. Naturwissenschaftliche Grundlagen; 2. Treibhausgas-Inventare; 3. Emissionshandel & Steuern; 4. Anpassungsstrategien an den Klimawandel.',
    'Abschlussquiz / Reflexionsbericht',
    'Grundlagenmodul für alle Fachrichtungen'
);

-- 25. Industrie, Innovation und Infrastruktur
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG9-G-III'),
    'Einführung in SDG 9: Aufbau einer resilienten Infrastruktur, Förderung nachhaltiger Industrialisierung und Unterstützung von Innovationen.',
    'Studierende verstehen den Zusammenhang zwischen wirtschaftlichem Wachstum und nachhaltiger Ressourcennutzung in der Industrie.',
    ARRAY['Infrastrukturplanung', 'Nachhaltige Produktion', 'Innovationsförderung'],
    '1. Bedeutung von Infrastruktur; 2. Kreislaufwirtschaft in der Industrie; 3. Forschungsförderung; 4. Technologietransfer in Schwellenländer.',
    'Online-Quiz / Portfolio',
    'Studierende der Wirtschaftswissenschaften, Ingenieurwesen und Politikwissenschaft'
);

-- Detail-Inserts für die Module 26 bis 30

-- 26. Städtebau im Zeichen der Nachhaltigkeit
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-SZN'),
    'Konzepte und Leitbilder für eine Stadtentwicklung, die ökologische Tragfähigkeit mit sozialer Gerechtigkeit verbindet.',
    'Studierende können städtebauliche Entwürfe hinsichtlich ihrer Nachhaltigkeit analysieren und alternative Konzepte zur Flächennutzung entwickeln.',
    ARRAY['Städtebauliche Analyse', 'Leitbildentwicklung', 'Ganzheitliche Planung'],
    '1. Geschichte des nachhaltigen Städtebaus; 2. Kompakte Stadt vs. Grüne Stadt; 3. Quartiersentwicklung; 4. Partizipationsmodelle.',
    'Projektentwurf oder Fallstudie',
    'Studierende der Architektur, Stadtplanung und Humangeographie'
);

-- 27. Entwurfsprinzipien zum klimasensitiven Bauen
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG11-V-EKB'),
    'Vermittlung von architektonischen Strategien, um Gebäude an die Herausforderungen des Klimawandels (Hitze, Starkregen) anzupassen.',
    'Teilnehmende beherrschen die Prinzipien des passiven Kühlens, der natürlichen Belüftung und des klimagerechten Materialeinsatzes.',
    ARRAY['Bauphysikalisches Grundverständnis', 'Klimagerechtes Entwerfen', 'Ressourceneffizienz'],
    '1. Klimatische Grundlagen; 2. Thermischer Komfort; 3. Gebäudehülle und Verschattung; 4. Low-Tech vs. High-Tech Lösungen.',
    'E-Prüfung / Online-Test',
    'Architekturstudierende und angehende Bauingenieure'
);

-- 28. Sauberes Wasser und Sanitäreinrichtungen
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG6-G-SWS'),
    'Grundlagenmodul zum SDG 6: Globale Wasserkrise, Trinkwasserversorgung und innovative Sanitärsysteme.',
    'Absolventen verstehen den Wasserkreislauf unter anthropogenem Druck und kennen technische Ansätze zur Abwasserreinigung und Wasserwiederverwendung.',
    ARRAY['Hydrologisches Grundwissen', 'Umwelttechnische Bewertung', 'Globales Bewusstsein'],
    '1. Die globale Wasserressource; 2. Wasseraufbereitungstechnologien; 3. Ökologische Sanitärversorgung; 4. Virtuelles Wasser und Wasserfußabdruck.',
    'Abschlussquiz',
    'Grundlagenmodul für alle Fachrichtungen, insbesondere Umwelt- und Verfahrenstechnik'
);

-- 29. PtX-Lab-Challenge
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-CH-PTX'),
    'Interdisziplinäres Praxisformat zur Anwendung von Power-to-X Wissen auf reale industrielle oder kommunale Fragestellungen.',
    'Studierende können theoretisches Wissen über Sektorenkopplung in konkrete Projektideen überführen und diese im Team präsentieren.',
    ARRAY['Transferkompetenz', 'Teamleitung', 'Sektorenkopplung'],
    '1. Einführung in das PtX-Lab; 2. Identifikation von Use-Cases; 3. Wirtschaftlichkeitsbetrachtung; 4. Final Pitch.',
    'Präsentation der Gruppenergebnisse',
    'Studierende mit technischem Fokus (Energietechnik, Wi-Ing) und Lust auf Praxis'
);

-- 30. Gesundheit und Wohlergehen
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG3-G-GUW'),
    'Grundlagenkurs zum SDG 3: Globale Gesundheitssysteme, Infektionskrankheiten und die Bedeutung von mentaler Gesundheit.',
    'Die Teilnehmenden verstehen den Zusammenhang zwischen Umweltbedingungen (z.B. Luftqualität) und menschlicher Gesundheit (One-Health-Ansatz).',
    ARRAY['Gesundheitskompetenz', 'Systemisches Denken', 'Interdisziplinäre Reflexion'],
    '1. Globale Krankheitslast; 2. Gesundheitssysteme im Vergleich; 3. Umwelteinflüsse auf die Gesundheit; 4. Prävention und Aufklärung.',
    'Portfolio / E-Exam',
    'Interdisziplinäres Grundlagenmodul für alle Studierenden'
);

-- Detail-Inserts für die Module 31 bis 35

-- 31. Digitale Bildung für nachhaltige Entwicklung
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG4-V-DBNE'),
    'Untersuchung des Potenzials digitaler Medien, um Bildung für nachhaltige Entwicklung (BNE) breitenwirksam und interaktiv zu gestalten.',
    'Teilnehmende können digitale Bildungstools kritisch bewerten und eigene Lehr-Lern-Szenarien entwerfen, die technologische und ökologische Aspekte vereinen.',
    ARRAY['Medienpädagogik', 'Didaktische Gestaltung', 'Digital Literacy'],
    '1. Grundlagen der BNE; 2. Potenziale der Digitalisierung; 3. Tools und Plattformen; 4. Erstellung digitaler Lernressourcen.',
    'Projektarbeit (Erstellung eines digitalen Lernmoduls)',
    'Studierende des Lehramts, der Informatik und Bildungswissenschaften'
);

-- 32. Keine Armut
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG1-G-KA'),
    'Grundlagenmodul zum SDG 1: Analyse der multidimensionalen Ursachen von Armut und Diskussion globaler Lösungsstrategien.',
    'Studierende verstehen den Unterschied zwischen absoluter und relativer Armut und können die Wirksamkeit von Sozialschutzsystemen und Entwicklungszusammenarbeit beurteilen.',
    ARRAY['Socio-economic Analysis', 'Empathievermögen', 'Globales Bewusstsein'],
    '1. Definitionen von Armut; 2. Globale Verteilung; 3. Ursachen und Folgen; 4. Politische Maßnahmen und Entwicklungsziele.',
    'Abschlussquiz / Portfolio',
    'Interdisziplinäres Grundlagenmodul für alle Fachrichtungen'
);

-- 33. Technologiebewertung
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-V-TBW'),
    'Methodische Einführung in die Abschätzung technologischer Folgen hinsichtlich Umwelt, Wirtschaft und Gesellschaft.',
    'Absolventen können Technikfolgenabschätzungen (TA) durchführen und komplexe Entscheidungsprozesse bei der Einführung neuer Technologien begleiten.',
    ARRAY['Kritisches Denken', 'Methodenkompetenz (TA)', 'Risikomanagement'],
    '1. Geschichte der Technologiebewertung; 2. Methoden (Szenarien, Delphi, LCA); 3. Partizipative Verfahren; 4. Fallbeispiele (KI, Gentechnik, Energie).',
    'Hausarbeit oder Fallstudienanalyse',
    'Studierende der Ingenieurwissenschaften, Wi-Ing und Technikphilosophie'
);

-- 34. Windkraftwerke
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-V-WKW'),
    'Detaillierte technische Einführung in die Funktionsweise, Planung und den Betrieb von Windenergieanlagen (onshore und offshore).',
    'Studierende beherrschen die aerodynamischen Grundlagen, kennen die mechanischen Komponenten und verstehen die Herausforderungen der Netzintegration.',
    ARRAY['Ingenieurtechnische Analyse', 'Energiewandlungskompetenz', 'Infrastrukturplanung'],
    '1. Physikalische Grundlagen (Betz-Limit); 2. Anlagentypen und Komponenten; 3. Standortplanung und Windmessung; 4. Wirtschaftlichkeit.',
    'E-Prüfung / Technisches Quiz',
    'Studierende des Maschinenbaus, der Energietechnik und Umwelttechnik'
);

-- 35. Hochwertige Bildung
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG4-G-HWB'),
    'Grundlagenkurs zum SDG 4: Analyse des weltweiten Zugangs zu Bildung sowie Qualitätsstandards für lebenslanges Lernen.',
    'Die Teilnehmenden kennen die globalen Bildungsindikatoren und können Strategien zur Förderung von Bildungsgerechtigkeit und Inklusion diskutieren.',
    ARRAY['Bildungspolitische Reflexion', 'Interkulturelle Kompetenz', 'Soziale Gerechtigkeit'],
    '1. Das Recht auf Bildung; 2. Bildungssysteme im Vergleich; 3. Barrieren (Gender, Armut, Flucht); 4. Zukunftsperspektiven der globalen Bildung.',
    'Abschlussquiz / Kurz-Essay',
    'Grundlagenmodul für alle Studierenden des SDG-Campus'
);

-- Die finalen Detail-Inserts (36 & 37)

-- 36. Solarkraftwerke
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-V-SKW'),
    'Vertiefung in die Technologie der Photovoltaik und Solarthermie zur direkten Nutzung der Sonnenenergie.',
    'Teilnehmende verstehen die physikalischen Prinzipien der Halbleiter-Solarzelle, können Ertragsprognosen erstellen und kennen die Komponenten von PV-Systemen.',
    ARRAY['Systemauslegung', 'Physikalisches Grundverständnis', 'Ressourceneffizienz'],
    '1. Solare Strahlung; 2. Photovoltaischer Effekt; 3. Modultechnologien und Wechselrichter; 4. Solarthermische Kraftwerke; 5. Speichersysteme.',
    'Technisches Abschlussquiz / E-Prüfung',
    'Studierende der Energietechnik, Physik und Elektrotechnik'
);

-- 37. Bezahlbare und saubere Energie
INSERT INTO module_details (module_id, abstract, learning_outcomes, competencies, content_structure, exam_type, target_group)
VALUES (
    (SELECT id FROM modules WHERE module_code = 'SDG7-G-BSE'),
    'Zentrales Grundlagenmodul zum SDG 7: Globale Energieversorgung, Energiegerechtigkeit und der Weg in eine CO2-freie Zukunft.',
    'Die Lernenden können den globalen Energiemix analysieren und die Bedeutung von Energieeffizienz und erneuerbaren Energien für die planetaren Grenzen einordnen.',
    ARRAY['Ganzheitliche Systemanalyse', 'Energiewirtschaftliches Wissen', 'Ethische Reflexion'],
    '1. Energie als Grundlage der Entwicklung; 2. Fossile vs. Erneuerbare Energien; 3. Energiearmut und Zugang; 4. Politische Steuerungsinstrumente.',
    'Abschlussquiz / Portfolio',
    'Das fundamentale Grundlagenmodul für alle Teilnehmer des SDG-Campus'
);