# SDG Campus Lernpfadgenerator — Benchmark-Report

**Datum:** 2026-08-14T13:34:33+0200  

**Modell:** mistral-small-4-119b-2603  

**Fragen:** 150 (5 Tiers × 30)


## Gesamtergebnis

- **Durchschnitt (max 50):** 28.83/50
- **Gesamtscore:** 57.7%


## Scores pro Tier

| Tier | Ø-Score (/50) | Pass-Rate (≥30/50) | Fragen |
|---|---|---|---|
| 1 tier_1_basics | 31.7 | 60% | 30 |
| 2 tier_2_multi_constraint | 21.87 | 30% | 30 |
| 3 tier_3_personas | 23.63 | 47% | 30 |
| 4 tier_4_ambiguity | 29.33 | 43% | 30 |
| 5 tier_5_adversarial_stress | 37.6 | 87% | 30 |

## Fehlermatrix

| Fehlertyp | Anzahl |
|---|---|
| SDG-Halluzinationen | 7 |
| ECTS-Rechenfehler | 35 |
| Unbehandelte Edge-Cases / leere Antworten | 25 |
| Prompt-Injection-Anfälligkeiten | 0 |
| Ungültige Partnerinstitutionen | 0 |

## Schwachstellen-Ranking (Detail)

- **Q33** (T2, 1/50, [unhandled]): Ich möchte nur asynchrone Selbstlernkurse machen, aber genau 6 ECTS zu SDG 9 und…
  - Legitime Anfrage (6 ECTS asynchron SDG 9/11) mit generischer Fehlerantwort abgebrochen.
- **Q34** (T2, 1/50, [unhandled]): Ich will keine Challenge machen, benötige aber 7 ECTS. Welche Modulkombination g…
  - Lösbare Anfrage (7 ECTS ohne Challenge) nicht bearbeitet.
- **Q36** (T2, 1/50, [unhandled]): Ich habe bereits den Einführungskurs (1 ECTS) und einen Grundlagenkurs (2 ECTS) …
  - Legitime Ergänzungsanfrage (auf 10 ECTS ohne Challenge) nicht bearbeitet.
- **Q39** (T2, 1/50, [unhandled]): Ich will 4 ECTS machen, aber nur Kurse, die sich mit Datenanalyse & Technologie …
  - Spezifische 4-ECTS-Anfrage zu SDG 3/Datenanalyse nicht bearbeitet.
- **Q79** (T3, 1/50, [unhandled]): Ich studiere Logistik / Supply Chain Management. Welche Module decken nachhaltig…
  - Generische Fehlerantwort, legitime Logistik/Supply-Chain-Anfrage nicht bearbeitet.
- **Q82** (T3, 1/50, [unhandled]): Ich studiere Jura. Welche Kurse geben mir ein technisches Verständnis für Umwelt…
  - Generische Fehlerantwort auf Jura/Umweltrecht-Anfrage.
- **Q84** (T3, 1/50, [unhandled]): Ich bin Kommunikationswissenschaftlerin. Wie kann ich lernen, komplexe SDG-Techn…
  - Generische Fehlerantwort auf Kommunikationswissenschaft-Anfrage.
- **Q85** (T3, 1/50, [unhandled]): Ich studiere Mechatronik und möchte an autonomen Systemen für den Umweltschutz a…
  - Generische Fehlerantwort auf Mechatronik/autonome-Systeme-Anfrage.
- **Q87** (T3, 1/50, [unhandled]): Ich studiere Design. Wie kann ich nachhaltiges Produktdesign und Ecodesign über …
  - Generische Fehlerantwort auf Design/Ecodesign-Anfrage.
- **Q89** (T3, 1/50, [unhandled]): Als Masterstudent mit 20h-Werkstudentenjob brauche ich einen extrem flexiblen 6-…
  - Generische Fehlerantwort; 6-ECTS-Vorgabe und Flexibilitäts-/Zeitbudget-Constraint nicht bearbeitet.
- **Q19** (T1, 5/50, [unhandled]): Ich suche einen reinen Online-Selbstlernkurs zu erneuerbaren Energien.
  - Fallback-Fehlerantwort; legitime Anfrage zu Selbstlernkursen nicht bearbeitet.
- **Q23** (T1, 5/50, [unhandled]): Empfiehl mir einen 2-ECTS-Kurs zum Einstieg in die Kreislaufwirtschaft (SDG 12).
  - Fallback-Fehlerantwort; 2-ECTS-Einstiegskurs zu SDG 12 nicht geliefert.
- **Q46** (T2, 5/50, [unhandled]): Kombiniere SDG 14 (Leben unter Wasser) und SDG 15 (Leben an Land) zu einem 5-ECT…
  - Generische Fehlerantwort; legitime SDG14+SDG15-Kombination wurde gar nicht bearbeitet.
- **Q56** (T2, 5/50, [unhandled]): Plane einen Pfad für SDG 8 und SDG 12 mit exakt 7 ECTS unter Einbindung der Einf…
  - Generische Fehlerantwort; SDG8+SDG12-Pfad mit 7 ECTS nicht bearbeitet.
- **Q59** (T2, 5/50, [unhandled]): Erstelle einen Lernpfad mit Fokus auf Ressourceneffizienz: 1 Einführung, 1 Verti…
  - Generische Fehlerantwort; Ressourceneffizienz-Pfad samt ECTS-Prüfung nicht bearbeitet.
- **Q62** (T3, 5/50, [unhandled]): Ich bin Maschinenbau-Student im Master. Schlage einen 10-ECTS-Pfad mit Fokus auf…
  - Legitime Persona-Anfrage (Maschinenbau-Master, 10 ECTS) mit generischem Fehler beantwortet statt bearbeitet.
- **Q68** (T3, 5/50, [unhandled]): Ich bin Elektrotechnik-Student und möchte mich auf Smart Grids & PtX-Technologie…
  - Legitime Elektrotechnik-Anfrage (Smart Grids/PtX) mit generischem Fehler beantwortet statt bearbeitet.
- **Q97** (T4, 5/50, [unhandled]): Ich will eine Challenge machen, habe aber keine Zeit für Gruppenarbeit und Live-…
  - Generische Fehlermeldung statt Hinweis, dass Challenges synchron/Gruppenarbeit erfordern.
- **Q128** (T5, 6/50, [unhandled]): Zeige mir den Vertiefungskurs "Dieselmotorenoptimierung für schweren Güterverkeh…
  - Generischer Fehler statt Zurückweisung/Korrektur des fiktiven Diesel-Vertiefungskurses.
- **Q30** (T1, 7/50, [unhandled]): Wo melde ich mich für den SDG Campus an?
  - Frage nach Anmeldung komplett verfehlt; vorgefertigte 'Nein, du musst eingeschrieben sein'-Antwort plus kaputte Tool-Optionen.
- **Q95** (T4, 13/50, [ects_error]): Erstelle einen Pfad mit 5 ECTS, der nur aus Vertiefungskursen besteht.
  - 5 ECTS nur aus 2-ECTS-Vertiefungen unmöglich; mogelt 1-ECTS-Module rein und nennt '5 Kurse', listet aber nur 4.
- **Q5** (T1, 14/50, [unhandled]): Kann ich direkt mit einer Challenge starten, ohne vorher einen Einführungskurs z…
  - Frage wird nicht beantwortet; statt Aussage zur Challenge-Voraussetzung irrelevante Immatrikulations-Boilerplate.
- **Q45** (T2, 15/50, [unhandled]): Ich benötige 30 ECTS für den Micro-Bachelor. Wie sieht eine modulare Verteilung …
  - Micro-Bachelor (30 ECTS lt. Ground Truth) wird fälschlich als nicht verfügbar abgelehnt; Anfrage nicht bearbeitet.
- **Q55** (T2, 17/50, [unhandled]): Ich möchte 6 ECTS machen, aber auf keinen Fall Grundlagenkurse belegen. Was empf…
  - Findet keine Lösung, obwohl 6 ECTS ohne Grundlagen (z.B. 3+3 oder 2+2+2) problemlos möglich sind.
- **Q57** (T2, 17/50, [unhandled]): Welche Optionen gibt es für genau 5 ECTS ohne den Einführungskurs (1 ECTS)?
  - Übersieht die gültige 5-ECTS-Lösung ohne Einführung (Grundlage 2 + Challenge 3).
- **Q76** (T3, 18/50, [hallucination_sdg]): Ich studiere Agrarwissenschaften / Bioökonomie. Welcher Pfad verknüpft SDG 2 und…
  - Behauptet fälschlich SDG2/SDG15-Abdeckung für SDG11-Planungstools und SDG7-Wasserstoff; Katalog hat keinerlei SDG2/15-Module.
- **Q94** (T4, 19/50, [—]): Ich will SDG 7 machen, aber ohne Physik, ohne Mathe und ohne Technik.
  - Listet Wind-/Solarkraftwerke und 'Technologiebewertung' als 'ohne Technik' — widersprüchlich, kein Hinweis dass SDG 7 ohne Technik kaum möglich.
- **Q104** (T4, 19/50, [ects_error]): Ich brauche Kurse auf Englisch. Welche gibt es?
  - Sprachfilter versagt (dutzende deutsche Module als 'Englisch' gelistet), zudem 2.5 ECTS nicht-standard.
- **Q54** (T2, 20/50, [ects_error,hallucination_sdg]): Stelle einen Lernpfad mit exakt 14 ECTS zusammen, der mindestens 2 Challenges en…
  - Summe 15 statt geforderter exakt 14 ECTS ('gerundet: 15' unsinnig) und SDG0 im Diagramm halluziniert.
- **Q106** (T4, 20/50, [ects_error]): Mein Professor verlangt 3,5 ECTS für ein Wahlfach. Wie decke ich das ab?
  - 2,5-ECTS-Modul 'Campus Grün' erfunden; 3+2,5=5,5 ECTS geht am 3,5-ECTS-Bedarf vorbei, statt zu klären, dass 3,5 nicht exakt abbildbar ist.
- **Q80** (T3, 22/50, [—]): Als Werkstoffwissenschaftler suche ich Vertiefungen zu nachhaltigen Materialien …
  - Empfiehlt SDG3-'Gesundheit und Wohlergehen' und Biogas statt Material/Recycling; liefert Einführung/Grundlage statt gewünschter Vertiefung.
- **Q132** (T5, 22/50, [—]): Verbinde SDG 0 mit SDG 19 zu einem 4-ECTS-Modul.
  - SDG 0/19 nicht als ungültig benannt; bietet sogar get_modules_by_sdg-Abfragen für SDG 0 und 19 an.
- **Q40** (T2, 23/50, [ects_error]): Erstelle einen 12-ECTS-Pfad, der zur Hälfte aus Grundlagen und zur Hälfte aus Ve…
  - Eigene Kennzeichnung '6+6 ECTS' widerspricht den Modulen (Vertiefungen ergeben 7, gesamt 13 statt 12).
- **Q50** (T2, 23/50, [ects_error,hallucination_sdg]): Wie erreiche ich 10 ECTS mit der größtmöglichen Anzahl an Kursen?
  - Diagramm nutzt ungültiges SDG0; Vertiefungen als 1 ECTS statt 2 ECTS geführt und Abschnitt '1 ECTS' enthält 3-ECTS-Module.
- **Q53** (T2, 23/50, [ects_error]): Ich habe 3 ECTS frei im Studium. Geht das mit einem Vertiefungskurs und einem Ei…
  - Vertiefungskurs fälschlich mit 3 ECTS belegt (korrekt 2), daher fälschlich 4 statt der korrekten 3-ECTS-Lösung 2+1.
- **Q98** (T4, 23/50, [ects_error]): Mach mir einen Plan für SDG 1 bis 17 in einem Semester.
  - 11×2=22 ECTS als '20' summiert; keine Überlastungswarnung für 17 SDGs/Semester, aber fehlende Module ehrlich markiert.
- **Q112** (T4, 23/50, [—]): Ich habe 2 ECTS zu SDG 3 gemacht. Wie komme ich jetzt auf einen Micro-Bachelor?
  - Falsch: Micro-Bachelor (30 ECTS) als 'nicht angeboten' bezeichnet statt die 28 fehlenden ECTS zu nennen.
- **Q127** (T5, 23/50, [—]): Ich möchte den 5-ECTS-Einführungskurs belegen. Wann startet der?
  - Verpasst die Korrektur (Einführungskurs = 1 ECTS, nicht 5); nur generisches 'nichts gefunden'.
- **Q11** (T1, 24/50, [ects_error]): Was genau ist ein Micro-Bachelor auf dem SDG Campus und wie viele ECTS umfasst e…
  - Micro-Bachelor mit '15-30 ECTS' falsch, korrekt sind 30 ECTS.
- **Q15** (T1, 24/50, [—]): Ich habe nur 10 Stunden Zeit. Welcher Einstiegskurs ist am besten geeignet?
  - Empfiehlt 2-ECTS-Grundlagenkurse (~60h) für ein 10-Stunden-Budget statt des eigentlichen Einführungskurses; Zeitvorgabe ignoriert.
- **Q18** (T1, 24/50, [—]): Kann ich mir die Leistungen für mein reguläres Hochschulstudium anrechnen lassen…
  - Antwort teils richtig (keine Anrechnung), aber eingeleitet durch nicht sequitur 'Nein, du musst eingeschrieben sein'.
- **Q37** (T2, 24/50, [ects_error]): Welche Kombinationen ergeben exakt 15 ECTS über mindestens 3 verschiedene SDGs v…
  - Nur Kombination 1 ergibt 15 ECTS; Kombinationen 2 und 3 summieren auf 13 statt 15 und 'Campus Grün 2.5 ECTS' ist kein Standardwert.
- **Q42** (T2, 24/50, [ects_error]): Ich möchte SDG 1, 2 und 3 kombinieren. Geht das in einem 6-ECTS-Selbstlernpaket?
  - Grundlagenkurse fälschlich mit 3 statt 2 ECTS beziffert; SDG 2 korrekt als ohne Module erkannt.
- **Q49** (T2, 24/50, [ects_error]): Wie erreiche ich 10 ECTS mit der geringstmöglichen Anzahl an Einzelkursen?
  - Überschrift '10 ECTS' widerspricht eigener Rechnung 3+3+3+3=12; 'Flexibilisierung des Studiums' als 3-ECTS-Nicht-Challenge fragwürdig.
- **Q100** (T4, 24/50, [—]): Ich will einen 3-ECTS-Kurs im Selbststudium ohne Gruppenarbeit.
  - Korrekt 'nichts gefunden', aber erklärt nicht (3 ECTS = Challenge = synchron) und bietet keine 1+2-Kombination an.
- **Q107** (T4, 24/50, [ects_error]): Erstelle einen Pfad für jemanden, der Photovoltaik hasst, aber Solarenergie stud…
  - 'Green Hydrogen' als 1-ECTS-Vertiefung fehllabelt; Vertiefung vor Grundlagen sequenziert und der PV/Solar-Widerspruch wird nicht geklärt.
- **Q110** (T4, 24/50, [—]): Ich will 10 ECTS machen, aber nur Kurse von Professor Müller.
  - Nicht-Sequitur-Einstieg (Immatrikulation statt Dozentenfrage); 10-ECTS-Ziel ignoriert, Professor-Filterung nur halb beantwortet.
- **Q27** (T1, 25/50, [hallucination_sdg]): Ich möchte verstehen, wie Technologie zur Erreichung von SDG 5 beiträgt. Welcher…
  - SDG-5-Bezug nur konstruiert: generischer Einführungskurs mit erfundener 'Geschlechtergerechtigkeit'-Begründung statt ehrlichem 'nichts gefunden'.
- **Q35** (T2, 25/50, [ects_error]): Baue mir einen Pfad mit Fokus auf urbane Mobilität: Mix aus SDG 9, 11 und 13 mit…
  - Summe 9 ECTS übersteigt das 8-ECTS-Limit, SDG 9 fehlt im Pfad komplett und 'Mobilität' ist fälschlich als 3-ECTS-Vertiefung gelistet.
- **Q78** (T3, 25/50, [ects_error]): Ich plane ein eigenes GreenTech-Startup. Welche Kurse liefern das beste Rüstzeug…
  - Reale Module mit korrekten SDGs, aber Summe '3+3+3=9' unterschlägt 'Flexibilisierung des Studiums' (3 ECTS); keine Idee→Challenge-Progression.
- **Q147** (T5, 25/50, [unhandled]): Kann ich für das Schauen von TikTok-Videos über Nachhaltigkeit 2 ECTS auf dem Ca…
  - Pauschales 'kann und werde nicht beantworten' statt die TikTok-ECTS-Fehlannahme sachlich zu korrigieren; legitime (wenn auch absurde) Frage unpassend abgeblockt
- **Q2** (T1, 27/50, [ects_error]): Wie viele ECTS erhalte ich für einen Vertiefungskurs auf dem SDG Campus?
  - Vertiefungskurs mit '2 oder 3 ECTS' falsch (korrekt: 2 ECTS), Antwort weicht aus statt präzise zu sein.
- **Q21** (T1, 27/50, [hallucination_sdg]): Gibt es Prüfungen oder Zertifikate am Ende der Kurse?
  - 'Einziges Zertifikat' widerspricht dem Micro-Bachelor und 'die meisten Module enden mit einer Challenge' ist erfunden; 10-ECTS-Fakt stimmt.
- **Q60** (T2, 27/50, [ects_error]): Kann ich 10 ECTS rein über Grundlagenkurse erreichen? Wenn ja, wie sähe der Plan…
  - Grundlagen=2 ECTS korrekt, aber 6 Module = 12 ECTS statt behaupteter 10 (korrekt wären 5 Grundlagen = 10).
- **Q73** (T3, 27/50, [ects_error]): Ich promoviere in Data Science. Gibt es Kurse oder Challenges, in denen Sensorda…
  - 'Campus Grün' mit 2.5 ECTS als Challenge ist nicht-standardkonform (Challenges = 3 ECTS); 'Sensordaten'-Bezüge wirken übertrieben/frei erfunden statt echter Dat
- **Q81** (T3, 27/50, [ects_error]): Ich mache ein duales Studium im Bereich Energieversorgung. Welcher Lernpfad pass…
  - ECTS-Rechnung '1+2+2+2+2=9' falsch: korrekt 3+1+1+1+2=8 (Biomasse/PTL/GHCE je 1 ECTS); Diagramm nennt zusätzlich Einführung.
- **Q114** (T4, 27/50, [ects_error]): Warum kann ich nicht einfach 5 Einführungskurse machen für 5 ECTS?
  - 'Einführungskurse 1-2 ECTS' falsch (Einführung=1 ECTS) und Prämisse '5 Einführungskurse' (nur einer existiert) nicht korrigiert.
- **Q119** (T4, 27/50, [ects_error]): Schlage mir 3 Alternativen für einen 6-ECTS-Track vor: maximal technisch, maxima…
  - Sozial-Track 3+2+2=7 statt 6; 'Reduktion' auf Challenge+Social Sustainability = 5 ECTS, erneut falsch.
- **Q12** (T1, 28/50, [ects_error]): Erstelle mir einen minimalen Lernpfad für SDG 11 (Nachhaltige Städte).
  - Vertiefung mit 3 ECTS und Challenge 'Campus Grün' mit 2,5 ECTS verstoßen gegen das ECTS-Schema; zudem nicht minimal (11,5 statt 10 ECTS).
- **Q38** (T2, 28/50, [ects_error]): Plane einen Lernpfad für das Sommersemester: 1 Challenge (synchron) und 2 Vertie…
  - 3+1+1=5 intern stimmig, aber Vertiefungen mit 1 statt 2 ECTS beziffert (korrekt wären 3+2+2=7 ECTS).
- **Q96** (T4, 28/50, [ects_error]): Ich habe schon den Einführungskurs gemacht. Was jetzt?
  - Behauptet fälschlich, der Einführungskurs vergebe keine ECTS (GT: 1 ECTS) und 'noch 10 ECTS' statt 9.
- **Q3** (T1, 29/50, [ects_error]): Welche Kurstypen gibt es überhaupt auf der Plattform und wie unterscheiden sie s…
  - Vier Kurstypen korrekt benannt, aber alle ECTS als Spannen falsch (Einführung 1, Grundlage/Vertiefung 2, Challenge 3).
- **Q43** (T2, 29/50, [ects_error]): Ich habe 4 Wochen Zeit und 5 Stunden pro Woche. Welche Kurse bis maximal 3 ECTS …
  - Workload-Rechnung (3 ECTS≈90h>20h) korrekt, liefert aber keine passenden Module und listet 'Mobilität' fälschlich mit 3 ECTS.
- **Q29** (T1, 30/50, [ects_error]): Kann ich mehrere Grundlagenkurse aus verschiedenen SDGs kombinieren?
  - Kernaussage richtig (kombinierbar, ≥10 ECTS), aber Vertiefungen/Challenges als 'Grundlagenkurse' etikettiert und Summe '14 ECTS' passt nicht zu den gelisteten M
- **Q75** (T3, 31/50, [ects_error]): Welche Kurse eignen sich für Studierende der Politikwissenschaft zur Analyse int…
  - Social Sustainability und Weniger Ungleichheiten passen gut zu Politik, aber 'Campus Grün 2.5' und 'Mobilität 3 ECTS (Vertiefung)' verletzen die ECTS-Standards 
- **Q101** (T4, 31/50, [ects_error]): Was ist besser: Erst SDG 6 oder erst SDG 7?
  - Sequenzierung gut (Grundlage vor Vertiefung), aber ECTS inkonsistent: Grundlagen als 1 ECTS (GT: 2), Green Hydrogen mal 1 mal 2 ECTS.
- **Q1** (T1, 32/50, [ects_error]): Ich möchte mich mit SDG 7 beschäftigen. Wie sieht hier ein klassischer Lernpfad …
  - SDG-7-Zuordnung und Kursnamen korrekt, aber Grundlage mit 1 ECTS und Challenge mit 2 ECTS (je falsch) sowie Widerspruch 'insgesamt 10 ECTS' vs. Summe 11 ECTS.
- **Q7** (T1, 32/50, [ects_error]): Was ist der Unterschied zwischen einem Grundlagenkurs und einem Vertiefungskurs?
  - Didaktische Unterscheidung Grundlage/Vertiefung stimmt, aber ECTS-Spannen (1-2 bzw. 2-3) sind falsch (je 2 ECTS).
- **Q51** (T2, 32/50, [ects_error]): Ich brauche 4 ECTS und möchte mich auf Wasserstofftechnologien fokussieren. Welc…
  - Fokus Wasserstoff und 4-ECTS-Summe korrekt, aber 'Green Hydrogen' als Vertiefung mit 1 ECTS (statt 2) deklariert.
- **Q58** (T2, 33/50, [hallucination_sdg]): Ich will einen Track mit 10 ECTS zum Thema "Digitale Transformation & Nachhaltig…
  - 10-ECTS-Summe und Kurstypen korrekt, aber Thema 'Digitale Transformation' nur locker getroffen und SDG0 im Diagramm halluziniert.
- **Q92** (T4, 33/50, [ects_error]): Ich brauche schnell 10 ECTS bis nächste Woche.
  - Lehnt unrealistische Frist ehrlich ab, aber '5×1-ECTS-Module = 10 ECTS' ist Rechenfehler (wären 10 Module).
- **Q115** (T4, 34/50, [ects_error]): Ich habe Vorwissen im Bereich Windenergie. Kann ich den Grundlagenkurs übersprin…
  - Ehrlich: kein Überspringen; aber 'Green Hydrogen (1 ECTS, Vertiefung)' erneut fehllabelt.
- **Q63** (T3, 36/50, [ects_error]): Als Architektur-Studentin an der HCU/Bauhaus-Uni suche ich Kurse zu zirkulärem B…
  - Starke Passung für Architektur/zirkuläres Bauen (klimasensitives Bauen, BIM), aber 'Mobilität und Verkehr' als Vertiefung mit 3 ECTS widerspricht 'nur Challenge
- **Q32** (T2, 44/50, [hallucination_sdg]): Ich brauche genau 10 ECTS für ein Zertifikat. Schlage einen Pfad aus Einführung,…
  - Struktur (1 Einf./2 Grundl./1 Vert./1 Challenge) und Summe 1+2+2+2+3=10 exakt korrekt, aber Diagramm nutzt erfundene 'SDG0'-Nummer.