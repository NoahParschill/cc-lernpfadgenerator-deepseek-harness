<?php
// Pfad: frontend/moodle_plugin/local/ai_system/index.php
require_once('api_client.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    // CSRF-Schutz via Moodle sesskey
    $sesskey = $_POST['sesskey'] ?? '';
    if (!confirm_sesskey($sesskey)) {
        http_response_code(403);
        echo json_encode(['reply' => 'Fehler: Ungültige Session. Bitte Seite neu laden.']);
        exit;
    }
    $userMessage = trim($_POST['message']);
    if (mb_strlen($userMessage) > 4000) {
        http_response_code(400);
        echo json_encode(['reply' => 'Fehler: Nachricht zu lang (max. 4000 Zeichen).']);
        exit;
    }
    try {
        $client = new api_client();
        $response = $client->send_to_ai($userMessage);
        echo json_encode(['reply' => $response]);
    } catch (\Exception $e) {
        error_log('AI API error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['reply' => 'Fehler: Der Assistent ist momentan nicht verfuegbar.']);
    }
    exit;
}

// Embed-Modus: Nur der Chat-Overlay (für das seitenweite Widget via before_footer)
$embed = (($_GET['embed'] ?? '') === '1');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SDG Campus – KI Studienberater</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.1.6/dist/purify.min.js"></script>

<link rel="stylesheet" href="styles.css?v=<?php echo filemtime(__DIR__.'/styles.css'); ?>">
</head>
<body<?php echo $embed ? ' class="ai-embed"' : ''; ?>>

<?php if (!$embed): ?>
<!-- ═══ NAVBAR ═══ -->
<nav class="navbar">
  <a href="/"><img src="https://sdg-campus.de/pluginfile.php/1/theme_boost_union/logocompact/300x300/1771877002/SDG-Campus-Logo-Beta.png" alt="SDG Campus" class="logo"></a>
  <ul class="nav-links">
    <li><a href="/my/">Dashboard</a></li>
    <li><a href="/my/courses.php">Meine Kurse</a></li>
    <li><a href="/course/view.php?id=155">Alle Kurse</a></li>
    <li class="user-btn"><img src="https://sdg-campus.de/pluginfile.php/592/user/icon/sdg_boost_union/f2?rev=141425" alt=""><span>User</span></li>
  </ul>
</nav>

<!-- ═══ HERO ═══ -->
<section class="hero">
  <h1>Lerne, die Welt zu gestalten</h1>
</section>

<!-- ═══ WELCOME ═══ -->
<section class="section welcome-grid">
  <h2 class="section-title">Deine Lernplattform f&uuml;r <br>nachhaltiges Wissen</h2>
  <div>
    <p>Lerne die Nachhaltigkeitsziele der UN kennen und erfahre alles &uuml;ber Technologien, die uns helfen, diesen Zielen n&auml;her zu kommen.
    Belege unsere Online-Kurse und lerne zeit- und ortsunabh&auml;ngig. Es besteht sogar die M&ouml;glichkeit, die Kurse f&uuml;r Studieng&auml;nge anrechnen zu lassen.</p>
  </div>
</section>

<!-- ═══ KURSANGEBOT ═══ -->
<section class="section">
  <h2 class="section-title">Unser Kursangebot rund um eine nachhaltige Zukunft</h2>
  <p class="section-sub">W&auml;hle aus einer Vielzahl an Lernangeboten zu den wichtigsten Themen unserer Zeit. Die Nachhaltigkeitsziele (SDGs) dienen dabei als Orientierung.</p>
</section>

<section class="section">
  <div class="sdg-grid">
    <a href="/course/view.php?id=92" class="sdg-card" style="background-image:url(https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/sdg7.jpg);">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/SDG-icon-DE-07.jpg" class="icon" alt="">
    </a>
    <a href="/course/view.php?id=101" class="sdg-card" style="background-image:url(https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/sdg4_pic.jpg);">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/SDG-icon-DE-04.jpg" class="icon" alt="">
    </a>
    <a href="/course/view.php?id=140" class="sdg-card" style="background-image:url(https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/sdg9_pic.jpg);">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/SDG-icon-DE-09.jpg" class="icon" alt="">
    </a>
    <a href="/course/view.php?id=102" class="sdg-card tall" style="background-image:url(https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/sdg11_pic.jpg);">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/SDG-icon-DE-11.jpg" class="icon" alt="">
    </a>
    <a href="/course/view.php?id=194" class="sdg-card" style="background-image:url(https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/sdg6_pic.jpg);">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/SDG-icon-DE-06.jpg" class="icon" alt="">
    </a>
    <a href="/course/view.php?id=152" class="sdg-card" style="background-image:url(https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/sdg1_pic.jpg);">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/SDG-icon-DE-01.jpg" class="icon" alt="">
    </a>
    <a href="/course/view.php?id=247" class="sdg-card" style="background-image:url(https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/sdg13_pic.png);">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/SDG-icon-DE-13.jpg" class="icon" alt="">
    </a>
    <a href="/course/view.php?id=241" class="sdg-card" style="background-image:url(https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/sdg3_pic.png);">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/SDG-icon-DE-03.jpg" class="icon" alt="">
    </a>
    <a href="/course/view.php?id=245" class="sdg-card" style="background-image:url(https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/sdg14_pic.png);">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/SDG-icon-DE-14.jpg" class="icon" alt="">
    </a>
  </div>
</section>

<!-- ═══ CTA ═══ -->
<section class="cta-section">
  <div class="section">
    <h2 class="section-title">Du wei&szlig;t noch nicht, welches SDG Dich besonders interessiert?</h2>
    <p>Hier gelangst Du zu allen Kursen, die es auf dem SDG Campus derzeit gibt.</p>
    <a href="/course/view.php?id=155" class="btn">Alle Kurse &rsaquo;</a>
  </div>
</section>

<!-- ═══ STUDENT IMAGE ═══ -->
<img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/students.jpg" alt="Studenten auf dem SDG Campus" class="student-img">

<!-- ═══ SO FUNKTIONIERT'S ═══ -->
<section class="section">
  <div class="welcome-grid">
    <h2 class="section-title">So funktioniert<br> das Lernen auf dem<br> SDG Campus</h2>
    <div>
      <p>Dein Lernerlebnis kannst Du mit dem &uuml;bergreifenden Einf&uuml;hrungskurs starten oder Du f&auml;ngst gleich in einem SDG Deiner Wahl mit dem Grundlagenkurs an. In jedem SDG kannst Du aus den Vertiefungskursen diejenigen w&auml;hlen, die Dich interessieren. Der gro&szlig;e Vorteil dieser Kurse ist, dass Du Dir neues Wissen aneignen (oder altes vertiefen) kannst zu einem Zeitpunkt und in einem Tempo, die f&uuml;r Dich passen.</p>
      <p>Challenges finden in hybrider oder in Pr&auml;senzform statt und bringen Lernende unterschiedlicher Hochschulen und Disziplinen zusammen. Gemeinsam mit anderen entwirfst Du L&ouml;sungsvorschl&auml;ge f&uuml;r reale Herausforderungen im Zusammenhang mit den Nachhaltigkeitszielen.</p>
      <a href="/course/view.php?id=66" class="btn" style="display:inline-block;background:#1b2915;color:#fff;padding:12px 28px;font-size:1.15rem;text-decoration:none;margin-top:20px;border-radius:4px;">Erfahre mehr &rsaquo;</a>
    </div>
  </div>
</section>

<!-- ═══ COURSE TYPE GRID ═══ -->
<section class="section">
  <div class="course-type-grid">
    <div class="course-type-box" style="background:#FF643C;color:#fff;">
      <h3>Einf&uuml;hrungskurs Nachhaltigkeit und Technologie</h3>
      <p>Lerne die Bedeutung von Nachhaltigkeit, Technologie und den Nachhaltigkeitszielen kennen.</p>
    </div>
    <div class="course-type-box" style="background:#0A7307;color:#fff;">
      <h3>Grundlagenkurse</h3>
      <p>Verschaffe Dir einen &Uuml;berblick &uuml;ber die spezifischen SDGs und L&ouml;sungsans&auml;tze.</p>
    </div>
    <div class="course-type-box" style="background:#D9FFD8;color:#222;">
      <h3>Vertiefungskurse</h3>
      <p>Lerne technologiebasierte L&ouml;sungsans&auml;tze zur Erreichung der SDGs kennen.</p>
    </div>
    <div class="course-type-box" style="background:#D8FD56;color:#222;">
      <h3>Challenges</h3>
      <p>Begegne den Herausforderungen von heute und gestalte in interdisziplin&auml;ren Gruppen die Zukunft von morgen.</p>
    </div>
  </div>
</section>

<!-- ═══ TEIL DEINES STUDIUMS ═══ -->
<section class="section">
  <div class="welcome-grid">
    <h2 class="section-title">Der SDG-Campus als Teil Deines Studiums</h2>
    <div>
      <p>F&uuml;r die erfolgreiche Teilnahme an Kursen des SDG-Campus erh&auml;ltst Du eine Leistungsbescheinigung im Wert von 1-3 ECTS (je nach Kursart und Arbeitsaufwand).</p>
      <p>F&uuml;r das erfolgreiche Absolvieren eines Lernpfades auf dem SDG-Campus kannst Du ein Hochschulzertifikat (das auf dieser Lernplattform auch als Certificate of Basic Studies bezeichnet wird) erhalten.</p>
      <a href="/course/view.php?id=65" class="btn" style="display:inline-block;background:#1b2915;color:#fff;padding:12px 28px;font-size:1.15rem;text-decoration:none;margin-top:20px;border-radius:4px;">Erfahre mehr &rsaquo;</a>
    </div>
  </div>
</section>

<!-- ═══ CHALLENGES ═══ -->
<section class="section">
  <div class="welcome-grid">
    <h2 class="section-title">Challenges</h2>
    <div>
      <p>Arbeite gemeinsam mit Studierenden anderer Hochschulen und Fachrichtungen an spannenden Challenges rund um die Nachhaltigkeitsziele. Entwickelt gemeinsam innovative L&ouml;sungen f&uuml;r reale Herausforderungen und leistet so einen Beitrag zu einer nachhaltigeren Zukunft.</p>
    </div>
  </div>
  <div class="challenge-grid">
    <div class="challenge-card" style="background:#FF643C;">
      <img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/creative.jpg" alt="">
      <h3>Challenge - Collaborative Ideation</h3>
      <p>SDG 4 - Hochwertige Bildung<br>30.04.2026 &ndash; 02.07.2026</p>
      <a href="/blocks/occoursemetaselect/detailpage.php?id=242" class="btn">Erfahre mehr &rsaquo;</a>
    </div>
    <div class="challenge-card" style="background:#D9FFD8;">
      <img src="https://sdg-campus.de/pluginfile.php/18933/block_html/content/rene-molenkamp--7gkAcVeJ5U-unsplash.jpg" alt="">
      <h3>Flexibilisierung des Studiums</h3>
      <p>SDG 4 - Hochwertige Bildung<br>13.04.2026 &ndash; 13.07.2026</p>
      <a href="/blocks/occoursemetaselect/detailpage.php?id=309" class="btn">Erfahre mehr &rsaquo;</a>
    </div>
    <div class="challenge-card" style="background:#D8FD56;">
      <img src="https://sdg-campus.de/pluginfile.php/18933/block_html/content/LV%20NamGer%20Banner%20MOODLE.jpg" alt="">
      <h3>Namibia &amp; Germany: Green Hydrogen</h3>
      <p>SDG 7 - Bezahlbare Energie<br>28.04.2026 &ndash; 07.07.2026</p>
      <a href="https://sdg-campus.de/blocks/occoursemetaselect/detailpage.php?id=310" class="btn">Erfahre mehr &rsaquo;</a>
    </div>
    <div class="challenge-card" style="background:#0A7307;color:#fff;">
      <img src="https://sdg-campus.de/pluginfile.php/18933/block_html/content/SDG_CampusGr%C3%BCn.jpg" alt="">
      <h3>Campus Gr&uuml;n</h3>
      <p>SDG 11 - Nachhaltige St&auml;dte<br>15.04.2026 &ndash; 15.07.2026</p>
      <a href="/blocks/occoursemetaselect/detailpage.php?id=307" class="btn">Erfahre mehr &rsaquo;</a>
    </div>
  </div>
</section>

<!-- ═══ PARTNER UNIVERSITIES ═══ -->
<section class="partner-logos">
  <h3>Der SDG Campus bietet Dir Lernangebote dieser Universit&auml;ten</h3>
  <div class="partner-row">
    <a href="https://www.tuhh.de/" target="_blank"><img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/tuhh.png" alt="TUHH"></a>
    <a href="https://www.hcu-hamburg.de/" target="_blank"><img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/hcu.png" alt="HCU"></a>
    <a href="https://www.uni-weimar.de/" target="_blank"><img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/weimar.png" alt="Bauhaus-Uni Weimar"></a>
  </div>
  <div class="partner-row">
    <a href="https://www.tum.de/" target="_blank"><img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/tum.png" alt="TUM"></a>
    <a href="https://www.uni-stuttgart.de/" target="_blank"><img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/stuttgart.png" alt="Uni Stuttgart"></a>
    <a href="https://www.uni-hannover.de/" target="_blank"><img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/luh.png" alt="LUH"></a>
  </div>
  <div class="partner-row">
    <a href="https://tu-dresden.de/" target="_blank"><img src="https://sdg-campus.de/pluginfile.php/9331/block_html/content/TUD_Logos_final_RGB_TUD_Logo_horizontal_schwarz_de.png" alt="TUD" style="max-height:65px;"></a>
    <a href="https://www.rwth-aachen.de/" target="_blank"><img src="https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/rwthaachen.png" alt="RWTH"></a>
  </div>
</section>
<?php endif; ?>

<!-- ═══ CHAT BACKDROP + FAB + OVERLAY ═══ -->
<?php if (!$embed): ?>
<div class="chat-backdrop" id="chatBackdrop" onclick="closeChat()"></div>

<div class="ai-fab" id="aiFab" onclick="onFabClick()">
  <button class="ai-fab-btn">
    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#111" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
      <line x1="12" y1="2" x2="12" y2="5"/>
      <circle cx="12" cy="1.5" r="1" fill="#111" stroke="none"/>
      <rect x="5" y="6" width="14" height="12" rx="2"/>
      <circle cx="9" cy="11" r="1.2" fill="#111" stroke="none"/>
      <circle cx="15" cy="11" r="1.2" fill="#111" stroke="none"/>
      <line x1="9" y1="15" x2="15" y2="15"/>
      <rect x="3" y="9" width="2" height="4" rx="0.5"/>
      <rect x="19" y="9" width="2" height="4" rx="0.5"/>
    </svg>
  </button>
</div>
<?php endif; ?>

<div class="chat-overlay<?php echo $embed ? ' open' : ''; ?>" id="chatOverlay">
  <div class="chat-inner">
    <div class="chat-sidebar" id="chatSidebar">
      <div class="chat-sidebar-header">
        <button class="new-chat-btn" onclick="newChat()"><i class="fa fa-plus"></i> <span>Neu</span></button>
        <button class="chat-export-btn" onclick="exportChat()" title="Chat exportieren">📋</button>
      </div>
      <div class="chat-sidebar-list" id="chatList"></div>
    </div>
    <div class="chat-main">
      <div class="chat-overlay-header">
        <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fa fa-bars"></i></button>
        <h2><i class="fa fa-robot"></i> KI Studienberater</h2>
        <button class="dark-toggle" id="darkToggle" onclick="toggleDarkMode()" title="Dark Mode"><span class="toggle-icon"></span></button>
      </div>
      <div class="chat-overlay-body" id="chatBox"></div>
      <div class="chat-overlay-input">
        <button class="voice-btn" id="voiceBtn" onclick="toggleVoice()">🎤</button>
        <input type="text" id="userInput" placeholder="Stelle eine Frage zum Studium..." autocomplete="off">
        <button onclick="sendMessage()"><i class="fa fa-paper-plane"></i></button>
      </div>
    </div>
  </div>
</div>


<script src="chat.js?v=<?php echo filemtime(__DIR__.'/chat.js'); ?>"></script>
</body>
</html>
