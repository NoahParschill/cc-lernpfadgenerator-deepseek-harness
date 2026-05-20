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
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; background: #f4f7f6; line-height: 1.6; }

/* ─── Navbar ─── */
.navbar { display: flex; align-items: center; justify-content: space-between; padding: 0 5%; height: 70px; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.1); position: sticky; top: 0; z-index: 100; }
.navbar .logo { height: 40px; }
.navbar .nav-links { display: flex; align-items: center; gap: 20px; list-style: none; }
.navbar .nav-links a { text-decoration: none; color: #003f74; font-weight: 500; font-size: .95rem; }
.navbar .nav-links a:hover { text-decoration: underline; }
.navbar .user-btn { display: flex; align-items: center; gap: 8px; }
.navbar .user-btn img { width: 35px; height: 35px; border-radius: 50%; }

/* ─── Sections ─── */
.section { width: 100%; max-width: 1130px; margin: 0 auto; padding: 40px 15px; }
.section-title { font-size: 2.8rem; font-weight: 700; line-height: 1.2; margin-bottom: 20px; color: #222; }
.section-sub { font-size: 1.05rem; color: #555; max-width: 600px; }

/* ─── Hero ─── */
.hero { width: 100%; height: 500px; background: url('https://sdg-campus.de/pluginfile.php/3592/mod_folder/content/0/header_SDG-Campus.jpg') center/auto 100% no-repeat; display: flex; align-items: flex-end; }
.hero h1 { font-size: 4rem; color: #fff; font-weight: 700; margin: 0 0 40px max(calc((100% - 1130px)/2), 15px); text-shadow: 0 2px 8px rgba(0,0,0,.4); }

/* ─── Welcome (2-col) ─── */
.welcome-grid { display: flex; gap: 120px; align-items: flex-start; }
.welcome-grid h2 { min-width: 300px; font-size: 1.8rem; }
.welcome-grid p { max-width: 520px; color: #555; }

/* ─── SDG Course Grid ─── */
.sdg-grid { display: flex; flex-wrap: wrap; gap: 30px; justify-content: center; margin: 30px 0; }
.sdg-card { width: 520px; height: 265px; border-radius: 0; overflow: hidden; position: relative; text-decoration: none; color: #fff; display: block; background-size: cover; background-position: center; }
.sdg-card .icon { position: absolute; bottom: 15px; left: 15px; width: 65px; height: 65px; }
.sdg-card.tall { height: 560px; }
.sdg-card .label { position: absolute; bottom: 15px; left: 95px; font-weight: 600; font-size: .95rem; text-shadow: 0 1px 4px rgba(0,0,0,.5); }
.sdg-card.big-panel { height: 265px; width: 100%; max-width: 520px; display: inline-flex; }

/* ─── CTA Section ─── */
.cta-section { background: #e6e6e6; padding: 50px 0; }
.cta-section .section-title { font-size: 1.8rem; }
.cta-section .btn { display: inline-block; background: #1b2915; color: #fff; padding: 12px 28px; font-size: 1.15rem; text-decoration: none; margin-top: 15px; border-radius: 4px; }
.cta-section .btn:hover { opacity: .9; }

/* ─── Student image ─── */
.student-img { width: 100%; max-width: 1130px; display: block; margin: 0 auto; }

/* ─── Course type boxes ─── */
.course-type-grid { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin: 30px 0; }
.course-type-box { width: 250px; height: 250px; padding: 15px; display: flex; flex-direction: column; justify-content: flex-start; }
.course-type-box h3 { font-size: 1.1rem; margin-bottom: 8px; }
.course-type-box p { font-size: .85rem; line-height: 1.4; }

/* ─── Challenge cards ─── */
.challenge-grid { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin: 30px 0; }
.challenge-card { width: 250px; min-height: 300px; position: relative; }
.challenge-card img { width: 100%; height: 140px; object-fit: cover; display: block; }
.challenge-card h3 { margin: 10px; font-size: .95rem; }
.challenge-card p { margin: 10px; font-size: .85rem; }
.challenge-card .btn { display: inline-block; margin: 0 10px 10px; font-size: .85rem; background: #000; color: #fff; border: none; padding: 8px 16px; text-decoration: none; border-radius: 4px; }

/* ─── Partner universities ─── */
.partner-logos { max-width: 930px; margin: 40px auto; text-align: center; }
.partner-logos h3 { margin-bottom: 30px; }
.partner-row { display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: 30px; margin: 15px 0; }
.partner-row img { max-height: 70px; }

/* ─── Floating AI Button ─── */
.ai-fab { position: fixed; bottom: 30px; right: 30px; z-index: 9999; cursor: pointer; }
.ai-fab-btn { width: 65px; height: 65px; border-radius: 50%; background: #fff; color: #222; border: none; font-size: 1.6rem; box-shadow: 0 4px 16px rgba(0,0,0,.15); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: transform .2s; }
.ai-fab-btn:hover { transform: scale(1.08); }
.ai-fab-tooltip { position: absolute; bottom: 75px; right: 0; background: #fff; color: #003f74; padding: 8px 14px; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,.12); white-space: nowrap; font-size: .9rem; font-weight: 500; pointer-events: none; transition: opacity .3s; }

/* ─── Chat Overlay (Slide-in) ─── */
.chat-overlay { position: fixed; top: 0; right: 0; width: 80vw; max-width: 1200px; min-width: 380px; height: 100vh; background: #fff; z-index: 10000; box-shadow: -6px 0 30px rgba(0,0,0,.12); transition: transform .35s cubic-bezier(.4,0,.2,1), visibility .35s; transform: translateX(calc(100% + 50px)); visibility: hidden; }
.chat-inner { display: flex; height: 100%; width: 100%; overflow: hidden; }
.chat-main { display: flex; flex-direction: column; flex: 1; min-width: 0; }
.chat-overlay.open { transform: translateX(0); visibility: visible; }
.chat-overlay-header { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; background: #fff; color: #222; border-bottom: 1px solid #e8eaed; flex-shrink: 0; }
.chat-overlay-header h2 { font-size: 1.05rem; display: flex; align-items: center; gap: 8px; font-weight: 600; color: #222; }
.chat-overlay-header .close-btn, .chat-overlay-header .sidebar-toggle { background: none; border: none; color: #555; font-size: 1.2rem; cursor: pointer; padding: 4px 8px; border-radius: 6px; }
.chat-overlay-header .close-btn:hover, .chat-overlay-header .sidebar-toggle:hover { background: #f0f0f0; }
.chat-overlay-body { flex: 1; overflow-y: auto; padding: 16px 20px; display: flex; flex-direction: column; gap: 6px; background: #fafbfc; }
.chat-overlay-body::-webkit-scrollbar { width: 6px; }
.chat-overlay-body::-webkit-scrollbar-thumb { background: #ccc; border-radius: 3px; }
.chat-overlay-body::-webkit-scrollbar-track { background: transparent; }
.chat-overlay-input { display: flex; padding: 12px 16px 16px; border-top: 1px solid #e8eaed; background: #fff; }
.chat-overlay-input input { flex: 1; padding: 10px 16px; border: 1px solid #d1d5db; border-radius: 20px; outline: none; font-size: .95rem; transition: border-color .2s; }
.chat-overlay-input input:focus { border-color: #003f74; box-shadow: 0 0 0 2px rgba(0,63,116,.15); }
.chat-overlay-input button { width: 38px; height: 38px; border-radius: 50%; background: #222; color: #fff; border: none; margin-left: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: .9rem; transition: background .2s; }
.chat-overlay-input button:hover { background: #000; }
.chat-overlay-input button:active { transform: scale(.95); }

/* ─── Chat-Backdrop ─── */
.chat-backdrop { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,.3); z-index: 9999; display: none; }
.chat-backdrop.open { display: block; }

/* ─── Chat messages ─── */
.chat-msg { display: flex; gap: 10px; max-width: 100%; width: 100%; margin-bottom: 4px; }
.chat-msg.user { align-self: flex-end; flex-direction: row-reverse; }
.chat-msg .avatar { width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .8rem; color: #fff; flex-shrink: 0; }
.chat-msg .avatar.bot { background: #555; }
.chat-msg .avatar.user { background: #222; }
.chat-msg .bubble { padding: 12px 16px; border-radius: 14px; font-size: .95rem; line-height: 1.65; word-wrap: break-word; max-width: 85%; }
.chat-msg.bot .bubble { background: #f7f8fa; border: 1px solid #e8eaed; border-bottom-left-radius: 2px; color: #1d1d1f; }
.chat-msg.user .bubble { background: #222; color: #fff; border-bottom-right-radius: 2px; }
/* bot markdown typography */
.chat-msg.bot .bubble h1 { font-size: 1.2rem; margin: 10px 0 6px; color: #222; }
.chat-msg.bot .bubble h2 { font-size: 1.1rem; margin: 8px 0 4px; color: #222; }
.chat-msg.bot .bubble h3 { font-size: 1rem; margin: 8px 0 4px; }
.chat-msg.bot .bubble p { margin: 0 0 8px; }
.chat-msg.bot .bubble ul, .chat-msg.bot .bubble ol { margin: 4px 0 8px; padding-left: 20px; }
.chat-msg.bot .bubble li { margin-bottom: 3px; }
.chat-msg.bot .bubble strong { font-weight: 600; }
.chat-msg.bot .bubble em { font-style: italic; }
.chat-msg.bot .bubble code { background: #e4e6e9; padding: 2px 6px; border-radius: 4px; font-size: .85rem; font-family: 'SF Mono', 'Fira Code', monospace; }
.chat-msg.bot .bubble pre { background: #1e1e2e; color: #cdd6f4; padding: 14px; border-radius: 8px; overflow-x: auto; margin: 10px 0; font-size: .85rem; line-height: 1.5; }
.chat-msg.bot .bubble pre code { background: none; padding: 0; border-radius: 0; font-size: inherit; }
.chat-msg.bot .bubble table { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: .85rem; }
.chat-msg.bot .bubble th, .chat-msg.bot .bubble td { border: 1px solid #ddd; padding: 6px 10px; text-align: left; }
.chat-msg.bot .bubble th { background: #e8eaed; font-weight: 600; }
.chat-msg.bot .bubble blockquote { border-left: 3px solid #222; margin: 8px 0; padding: 6px 12px; background: #f0f0f0; border-radius: 0 6px 6px 0; }
.chat-msg.bot .bubble hr { border: none; border-top: 1px solid #e0e0e0; margin: 12px 0; }
.chat-msg.bot .bubble a { color: #003f74; text-decoration: underline; }
.chat-msg.bot .bubble img { max-width: 100%; border-radius: 6px; margin: 6px 0; }



/* --- Chat Sidebar --- */
.chat-sidebar { width: 0; overflow: hidden; background: #202123; color: #fff; display: flex; flex-direction: column; padding: 0; transition: width .3s; flex-shrink: 0; }
.chat-sidebar.open { width: 240px; padding: 10px; }
.chat-sidebar-header { display: flex; align-items: center; gap: 6px; margin-bottom: 15px; }
.chat-sidebar-header .new-chat-btn { flex:1; background: none; border: 1px solid #4d4d4f; color: #fff; border-radius: 6px; padding: 8px 10px; cursor: pointer; font-size: .85rem; display:flex; align-items:center; justify-content:center; gap:6px; }
.chat-sidebar-header .new-chat-btn:hover { background: #2a2b32; }
.chat-sidebar-header .close-sidebar-btn { background: none; border: none; color: #8e8ea0; font-size: 1.3rem; cursor: pointer; }
.chat-sidebar-list { flex:1; overflow-y:auto; display:flex; flex-direction:column; gap:3px; }
.chat-sidebar-list .chat-item { padding: 8px 10px; border-radius: 6px; cursor: pointer; font-size: .8rem; color: #ececf1; display:flex; align-items:center; gap:8px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; position:relative; }
.chat-sidebar-list .chat-item:hover { background: #2a2b32; }
.chat-sidebar-list .chat-item.active { background: #343541; }
.chat-sidebar-list .chat-item .del { position:absolute; right:8px; display:none; color:#8e8ea0; font-size:.8rem; }
.chat-sidebar-list .chat-item:hover .del { display:block; }

@media (max-width:1200px) {
  .chat-overlay { width: 100%; max-width: none; min-width: 0; }
  .welcome-grid { flex-direction: column; gap: 30px; }
  .welcome-grid h2 { min-width: auto; }
  .hero h1 { font-size: 2.5rem; margin-left: 15px; }
  .section-title { font-size: 2rem; }
  .sdg-card { width: 100%; height: 220px; }
  .sdg-card.tall { height: 460px; }
}

/* ─── Mobile: Smartphones (320px–768px) ─── */
@media (max-width:768px) {
  .navbar { height: 56px; padding: 0 12px; }
  .navbar .logo { height: 28px; }
  .navbar .nav-links { gap: 12px; }
  .navbar .nav-links a { font-size: 0.8rem; }
  .hero { height: 280px; }
  .hero h1 { font-size: 1.6rem; margin: 0 0 20px 12px; }
  .section { padding: 20px 12px; }
  .section-title { font-size: 1.5rem; }
  .section-sub { font-size: 0.9rem; max-width: 100%; }
  .welcome-grid { flex-direction: column; gap: 20px; }
  .welcome-grid h2 { min-width: auto; font-size: 1.3rem; }
  .welcome-grid p { max-width: 100%; }
  .sdg-card { width: 100%; height: 200px; }
  .sdg-card.tall { height: 400px; }
  .sdg-card .icon { width: 50px; height: 50px; bottom: 10px; left: 10px; }
  .sdg-card .label { font-size: 0.8rem; left: 70px; }
  .course-type-box { width: 100%; max-width: 400px; height: auto; min-height: 180px; }
  .challenge-card { width: 100%; max-width: 400px; }
  .partner-row { gap: 16px; }
  .partner-row img { max-height: 40px; }

  /* Chat-Overlay: fullscreen auf Mobil */
  .chat-overlay { width: 100vw; max-width: none; min-width: 0; }
  .chat-overlay-header { padding: 10px 14px; }
  .chat-overlay-header h2 { font-size: 0.95rem; }
  .chat-overlay-body { padding: 10px 12px; }
  .chat-overlay-input { padding: 8px 10px 12px; }
  .chat-overlay-input input { font-size: 1rem; padding: 12px 16px; /* größere Touch-Fläche */ }
  .chat-overlay-input button { width: 44px; height: 44px; /* größere Touch-Fläche */ }

  /* Chat-Sidebar full-width overlay auf Mobil */
  .chat-sidebar.open { width: 100vw; }

  /* FAB: kleiner, nicht im Weg */
  .ai-fab { bottom: 16px; right: 16px; }
  .ai-fab-btn { width: 56px; height: 56px; font-size: 1.4rem; }
  .ai-fab-tooltip { bottom: 65px; font-size: 0.8rem; padding: 6px 10px; }

  /* Nachrichten-Bubbles füllen mehr Breite */
  .chat-msg .bubble { max-width: 92%; font-size: 0.9rem; padding: 10px 12px; }
  .chat-msg.bot .bubble h1 { font-size: 1.1rem; }
  .chat-msg.bot .bubble h2 { font-size: 1rem; }
  .chat-msg.bot .bubble pre { font-size: 0.75rem; padding: 10px; }
  .chat-msg.bot .bubble table { font-size: 0.75rem; }
  .chat-msg.bot .bubble th, .chat-msg.bot .bubble td { padding: 4px 6px; }
}

/* ─── Extra-Small: 320px–480px (ältere iPhones) ─── */
@media (max-width:480px) {
  .navbar { height: 48px; }
  .navbar .logo { height: 22px; }
  .navbar .nav-links { gap: 8px; }
  .navbar .nav-links a { font-size: 0.7rem; }
  .hero { height: 200px; }
  .hero h1 { font-size: 1.3rem; margin: 0 0 12px 10px; }
  .section-title { font-size: 1.25rem; }
  .sdg-card { height: 160px; }
  .sdg-card.tall { height: 340px; }
  .chat-overlay-header { padding: 8px 10px; }
  .chat-overlay-header h2 { font-size: 0.85rem; }
  .ai-fab-btn { width: 48px; height: 48px; font-size: 1.2rem; }
  .chat-msg .bubble { max-width: 95%; font-size: 0.85rem; }
}
</style>
</head>
<body>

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

<!-- ═══ CHAT BACKDROP + FAB + OVERLAY ═══ -->
<div class="chat-backdrop" id="chatBackdrop" onclick="closeChat()"></div>

<div class="ai-pointer" id="aiPointer">
  <div class="ai-pointer-text"><span class="sparkle">&#x2728;</span> Hey! Klick mich! <span class="sparkle">&#x2728;</span></div>
  <div class="ai-pointer-arrow">&#x1F447;</div>
</div>

<div class="ai-fab" id="aiFab" onclick="openChat(); hidePointer();">
  <div class="ai-fab-tooltip" id="aiFabTooltip">Fragen? Klick mich!</div>
  <button class="ai-fab-btn"><i class="fa fa-robot"></i></button>
</div>

<div class="chat-overlay" id="chatOverlay">
  <div class="chat-inner">
    <div class="chat-sidebar" id="chatSidebar">
      <div class="chat-sidebar-header">
        <button class="new-chat-btn" onclick="newChat()"><i class="fa fa-plus"></i> Neuer Chat</button>
        <button class="close-sidebar-btn" onclick="toggleSidebar()">&times;</button>
      </div>
      <div class="chat-sidebar-list" id="chatList"></div>
    </div>
    <div class="chat-main">
      <div class="chat-overlay-header">
        <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fa fa-bars"></i></button>
        <h2><i class="fa fa-robot"></i> KI Studienberater</h2>
        <button class="close-btn" onclick="closeChat()">&times;</button>
      </div>
      <div class="chat-overlay-body" id="chatBox"></div>
      <div class="chat-overlay-input">
        <input type="text" id="userInput" placeholder="Stelle eine Frage zum Studium..." autocomplete="off">
        <button onclick="sendMessage()"><i class="fa fa-paper-plane"></i></button>
      </div>
    </div>
  </div>
</div>

<script>
marked.setOptions({breaks:true,gfm:true});

let currentChatId = null;
let chats = JSON.parse(localStorage.getItem('ai_chats')) || [];
const chatBox = document.getElementById('chatBox');
const userInput = document.getElementById('userInput');

setTimeout(function(){var t=document.getElementById('aiFabTooltip');if(t)t.style.opacity='0';},5000);

function renderChatList() {
  var list = document.getElementById('chatList');
  list.innerHTML = '';
  chats.forEach(function(chat) {
    var item = document.createElement('div');
    item.className = 'chat-item' + (chat.id === currentChatId ? ' active' : '');
    item.innerHTML = '<i class="fa-regular fa-comment"></i><span>' + chat.title + '</span><i class="fa fa-trash del" onclick="deleteChat(event,\'' + chat.id + '\')"></i>';
    item.onclick = function() { loadChat(chat.id); };
    list.appendChild(item);
  });
}

function loadChatMessages(id) {
  var chat = chats.find(function(c){return c.id===id;});
  chatBox.innerHTML = '';
  if(!chat || chat.messages.length===0) {
    addBotMsg('Willkommen beim SDG Campus Assistenten! Wie kann ich Dir heute helfen?');
  } else {
    chat.messages.forEach(function(msg){addMsg(msg.role,msg.content);});
  }
  chatBox.scrollTop = chatBox.scrollHeight;
}

function loadChat(id) {
  currentChatId = id;
  loadChatMessages(id);
  renderChatList();
}

function newChat() {
  currentChatId = 'chat_' + Date.now();
  var newChat = {id:currentChatId, title:'Neuer Chat', messages:[]};
  chats.unshift(newChat);
  saveToStorage();
  renderChatList();
  chatBox.innerHTML = '';
  addBotMsg('Willkommen beim SDG Campus Assistenten! Wie kann ich Dir heute helfen?');
}

function deleteChat(event,id) {
  event.stopPropagation();
  chats = chats.filter(function(c){return c.id!==id;});
  saveToStorage();
  if(currentChatId===id) newChat();
  else renderChatList();
}

function saveToStorage() { localStorage.setItem('ai_chats', JSON.stringify(chats)); }

function toggleSidebar() {
  document.getElementById('chatSidebar').classList.toggle('open');
}

function hidePointer() { var p=document.getElementById('aiPointer'); if(p&&p.style){p.style.transition='opacity .5s,transform .5s';p.style.opacity='0';p.style.transform='scale(0) rotate(180deg)';} }

function openChat() {
  document.getElementById('chatOverlay').classList.add('open');
  document.getElementById('chatBackdrop').classList.add('open');
  if(chats.length===0) newChat();
  else if(!currentChatId) loadChat(chats[0].id);
  else loadChatMessages(currentChatId);
}

function closeChat() {
  document.getElementById('chatOverlay').classList.remove('open');
  document.getElementById('chatBackdrop').classList.remove('open');
  document.getElementById('chatSidebar').classList.remove('open');
}

function addBotMsg(text) {
  var div = document.createElement('div');
  div.className = 'chat-msg bot';
  div.innerHTML = '<div class="avatar bot"><i class="fa fa-robot"></i></div><div class="bubble">'+DOMPurify.sanitize(marked.parse(text))+'</div>';
  chatBox.appendChild(div);
}

function addUserMsg(text) {
  var div = document.createElement('div');
  div.className = 'chat-msg user';
  div.innerHTML = '<div class="avatar user"><i class="fa fa-user"></i></div><div class="bubble">'+text.replace(/\n/g,'<br>')+'</div>';
  chatBox.appendChild(div);
}

function addMsg(role,text) {
  if(role==='assistant') addBotMsg(text);
  else addUserMsg(text);
}

function sendMessage() {
  var msg = userInput.value.trim();
  if(!msg) return;
  userInput.value = '';
  addUserMsg(msg);

  var chat = chats.find(function(c){return c.id===currentChatId;});
  if(!chat) { newChat(); chat = chats.find(function(c){return c.id===currentChatId;}); }
  if(chat.messages.length===0) chat.title = msg.substring(0,25)+(msg.length>25?'...':'');
  chat.messages.push({role:'user',content:msg});
  saveToStorage();
  renderChatList();

  var botDiv = document.createElement('div');
  botDiv.className = 'chat-msg bot';
  botDiv.innerHTML = '<div class="avatar bot"><i class="fa fa-robot"></i></div><div class="bubble"></div>';
  chatBox.appendChild(botDiv);
  var contentDiv = botDiv.querySelector('.bubble');
  var fullResponse = '';

  // Letzte 10 Nachrichten als Kontext mitschicken
  var historyArr = [];
  if(chat && chat.messages) {
    var start = Math.max(0, chat.messages.length - 10);
    for(var h=start; h<chat.messages.length; h++) {
      historyArr.push({role: chat.messages[h].role, content: chat.messages[h].content});
    }
  }
  var historyStr = historyArr.length > 1 ? encodeURIComponent(JSON.stringify(historyArr.slice(0,-1))) : '';

  var es = new EventSource('sse_endpoint.php?session_id='+encodeURIComponent(currentChatId)+'&message='+encodeURIComponent(msg)+(historyStr?'&history='+historyStr:''));
  es.onmessage = function(e) {
    if(e.data==='[DONE]') {
      es.close();
      chat.messages.push({role:'assistant',content:fullResponse});
      saveToStorage();
      return;
    }
    try {
      var d = JSON.parse(e.data);
      if(d.error) { contentDiv.innerHTML='<span style="color:red;">Fehler: '+DOMPurify.sanitize(d.error)+'</span>'; es.close(); return; }
      if(d.content) { fullResponse+=d.content; contentDiv.innerHTML=DOMPurify.sanitize(marked.parse(fullResponse)); chatBox.scrollTop=chatBox.scrollHeight; }
    } catch(e) { console.error('SSE err',e); }
  };
  es.onerror = function() { es.close(); if(!fullResponse) contentDiv.innerHTML='Fehler: Verbindung zum Server fehlgeschlagen.'; };
}

userInput.addEventListener('keydown',function(e){if(e.key==='Enter')sendMessage();});
</script>
</body>
</html>
