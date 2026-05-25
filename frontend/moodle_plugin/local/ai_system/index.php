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
@media (orientation: portrait) and (max-width: 768px) {
  .ai-fab { bottom: 20px; right: 20px; }
  .ai-fab-btn { width: 80px; height: 80px; }
  .ai-fab-btn .robot-face { width: 62px; height: 66px; }
  .ai-fab-btn .robot-face svg { width: 62px; height: 66px; }
  .ai-fab-tooltip { bottom: 90px; right: 0; font-size: .8rem; padding: 8px 14px; }
  .ai-pointer { bottom: 105px; right: 20px; }
}
.ai-fab-btn { width: 100px; height: 100px; border-radius: 50%; background: #fff; color: #222; border: none; font-size: 1.7rem; box-shadow: 0 6px 30px rgba(0,0,0,.12), 0 0 0 1px rgba(0,0,0,.04); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .3s cubic-bezier(.4,0,.2,1); overflow: visible; position: relative; }
.ai-fab-btn:hover { transform: scale(1.06); box-shadow: 0 12px 40px rgba(0,0,0,.15), 0 0 0 1px rgba(0,0,0,.06); }
.ai-fab-btn:active { transform: scale(.94); box-shadow: 0 4px 20px rgba(0,0,0,.1), 0 0 0 1px rgba(0,0,0,.04); }
.ai-fab-btn .robot-face { position: relative; }
/* Antenne ist jetzt im SVG, kein CSS-Overlay mehr nötig */
.ai-fab-btn .robot-face { display: flex; align-items: center; justify-content: center; position: relative; width: 72px; height: 78px; overflow: visible; }
.ai-fab-btn .robot-face svg { width: 72px; height: 78px; display: block; }
.ai-fab-btn .robot-face .eye-pupil { animation: pupilGlow 1.8s ease-in-out infinite; transform-origin: center; }
@keyframes pupilGlow { 0%, 100% { opacity: .3; } 50% { opacity: 1; } }
.ai-fab-btn .robot-face .eye-lid { opacity: 0; transition: opacity .06s; }
.ai-fab-btn .robot-face .eye-lid.blink { animation: lidBlink 2.5s ease-in-out; }
@keyframes lidBlink { 0%, 88%, 100% { opacity: 0; } 90% { opacity: 1; } 92% { opacity: 0; } }
@keyframes antWobble {
  0%, 100% { transform: rotate(0deg); }
  10% { transform: rotate(-4deg); }
  20% { transform: rotate(3deg); }
  30% { transform: rotate(-2deg); }
  40%, 100% { transform: rotate(0deg); }
}
@keyframes antLight { 0%, 100% { opacity: .3; } 50% { opacity: 1; } }
.ai-fab-btn .robot-face .tooth { opacity: 1; transition: opacity .15s; }
/* Tooltip + Badge entfernt - nur noch Pointer */

/* ─── Chat Overlay (Slide-in) ─── */
.chat-overlay { position: fixed; top: 0; right: 0; width: 80vw; max-width: 1100px; min-width: 380px; height: 100vh; background: #fff; z-index: 10000; box-shadow: -8px 0 40px rgba(0,0,0,.1); transition: transform .4s cubic-bezier(.4,0,.2,1), visibility .4s; transform: translateX(calc(100% + 50px)); visibility: hidden; }

/* Mobile: Chat von unten hochschieben (Hochkant / Portrait) */
@media (orientation: portrait) and (max-width: 768px) {
  .chat-overlay {
    top: auto; bottom: 0; left: 0; right: 0;
    width: 100%; max-width: 100%; min-width: 0;
    height: 92vh;
    box-shadow: 0 -8px 40px rgba(0,0,0,.12);
    border-radius: 20px 20px 0 0;
    transform: translateY(calc(100% + 20px));
  }
  .chat-overlay.open { transform: translateY(0); }
  .chat-sidebar { width: 0; }
  .chat-sidebar.open { width: 200px; padding: 12px; }
  .chat-overlay-body { padding: 16px; }
  .chat-overlay-input { padding: 10px 14px 14px; }
  .chat-overlay-input input { padding: 10px 16px; font-size: .9rem; }
  .chat-overlay-header { padding: 14px 16px; }
  .chat-msg .bubble { max-width: 88%; font-size: .9rem; padding: 10px 14px; }
  .chat-msg .avatar { width: 28px; height: 28px; font-size: .7rem; }
}
.chat-inner { display: flex; height: 100%; width: 100%; overflow: hidden; }
.chat-main { display: flex; flex-direction: column; flex: 1; min-width: 0; background: #f8f9fb; }
.chat-overlay.open { transform: translateX(0); visibility: visible; }
.chat-overlay-header { display: flex; align-items: center; justify-content: space-between; padding: 18px 24px; background: #fff; color: #222; border-bottom: 1px solid #eef0f2; flex-shrink: 0; }
.chat-overlay-header h2 { font-size: 1.05rem; display: flex; align-items: center; gap: 10px; font-weight: 600; color: #222; letter-spacing: -.01em; }
.chat-overlay-header h2 i { color: #888; }
.chat-overlay-header .close-btn, .chat-overlay-header .sidebar-toggle { background: none; border: none; color: #666; font-size: 1.3rem; cursor: pointer; padding: 6px 10px; border-radius: 8px; transition: all .2s; }
.chat-overlay-header .close-btn:hover, .chat-overlay-header .sidebar-toggle:hover { background: #f3f4f6; color: #222; }
.chat-overlay-body { flex: 1; overflow-y: auto; padding: 20px 24px; display: flex; flex-direction: column; gap: 8px; background: #f8f9fb; }
.chat-overlay-body::-webkit-scrollbar { width: 6px; }
.chat-overlay-body::-webkit-scrollbar-thumb { background: #d0d0d0; border-radius: 3px; }
.chat-overlay-body::-webkit-scrollbar-track { background: transparent; }
.chat-overlay-input { display: flex; padding: 14px 20px 18px; border-top: 1px solid #eef0f2; background: #fff; gap: 8px; }
.chat-overlay-input input { flex: 1; padding: 12px 20px; border: 1px solid #e0e2e5; border-radius: 24px; outline: none; font-size: .95rem; transition: all .25s; background: #f8f9fb; }
.chat-overlay-input input:focus { border-color: #222; box-shadow: 0 0 0 3px rgba(0,0,0,.06); background: #fff; }
.chat-overlay-input input::placeholder { color: #aaa; }
.chat-overlay-input button { width: 42px; height: 42px; border-radius: 50%; background: #222; color: #fff; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: .95rem; transition: all .25s; flex-shrink: 0; }
.chat-overlay-input button:hover { background: #000; transform: scale(1.05); }
.chat-overlay-input button:active { transform: scale(.92); }

/* ─── Chat-Backdrop ─── */
.chat-backdrop { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,.25); z-index: 9999; display: none; backdrop-filter: blur(2px); -webkit-backdrop-filter: blur(2px); }
.chat-backdrop.open { display: block; }

/* ─── Streaming Indicator ─── */
.typing-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #aaa; margin: 0 2px; animation: typingPulse 1.2s infinite ease-in-out; }
.typing-dot:nth-child(2) { animation-delay: .2s; }
.typing-dot:nth-child(3) { animation-delay: .4s; }
@keyframes typingPulse { 0%, 60%, 100% { opacity: .3; transform: scale(.8); } 30% { opacity: 1; transform: scale(1.1); } }

/* ─── Chat messages ─── */
.chat-msg { display: flex; gap: 12px; max-width: 100%; width: 100%; margin-bottom: 6px; animation: msgIn .3s ease-out; }
.chat-msg.user { align-self: flex-end; flex-direction: row-reverse; }
.chat-msg .avatar { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .8rem; color: #fff; flex-shrink: 0; }
.chat-msg .avatar.bot { background: linear-gradient(135deg, #555, #777); box-shadow: 0 2px 6px rgba(0,0,0,.08); }
.chat-msg .avatar.user { background: linear-gradient(135deg, #222, #444); box-shadow: 0 2px 6px rgba(0,0,0,.08); }
.chat-msg .bubble { padding: 14px 18px; border-radius: 16px; font-size: .95rem; line-height: 1.65; word-wrap: break-word; max-width: 82%; }
.chat-msg.bot .bubble { background: #fff; border: 1px solid #e8eaed; border-bottom-left-radius: 4px; color: #1d1d1f; box-shadow: 0 2px 8px rgba(0,0,0,.04); }
.chat-msg.user .bubble { background: linear-gradient(135deg, #222, #383838); color: #fff; border-bottom-right-radius: 4px; }
/* bot markdown typography */
.chat-msg.bot .bubble h1 { font-size: 1.25rem; margin: 14px 0 8px; color: #111; letter-spacing: -.01em; }
.chat-msg.bot .bubble h2 { font-size: 1.1rem; margin: 12px 0 6px; color: #222; }
.chat-msg.bot .bubble h3 { font-size: 1rem; margin: 10px 0 4px; color: #333; }
.chat-msg.bot .bubble p { margin: 0 0 10px; }
.chat-msg.bot .bubble p:last-child { margin-bottom: 0; }
.chat-msg.bot .bubble ul, .chat-msg.bot .bubble ol { margin: 4px 0 10px; padding-left: 22px; }
.chat-msg.bot .bubble li { margin-bottom: 4px; }
.chat-msg.bot .bubble li::marker { color: #888; }
.chat-msg.bot .bubble strong { font-weight: 600; color: #111; }
.chat-msg.bot .bubble em { font-style: italic; }
.chat-msg.bot .bubble code { background: #eef0f2; padding: 2px 8px; border-radius: 6px; font-size: .85rem; font-family: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace; color: #e34; }
.chat-msg.bot .bubble pre { background: #1a1b26; color: #a9b1d6; padding: 16px; border-radius: 10px; overflow-x: auto; margin: 12px 0; font-size: .85rem; line-height: 1.55; }
.chat-msg.bot .bubble pre code { background: none; padding: 0; border-radius: 0; font-size: inherit; color: inherit; }
.chat-msg.bot .bubble table { border-collapse: collapse; width: 100%; margin: 10px 0; font-size: .85rem; border-radius: 8px; overflow: hidden; }
.chat-msg.bot .bubble th, .chat-msg.bot .bubble td { border: 1px solid #e4e6e9; padding: 8px 12px; text-align: left; }
.chat-msg.bot .bubble th { background: #f3f4f6; font-weight: 600; color: #222; }
.chat-msg.bot .bubble tr:nth-child(even) td { background: #fafbfc; }
.chat-msg.bot .bubble blockquote { border-left: 3px solid #FF643C; margin: 10px 0; padding: 8px 16px; background: #fff5f2; border-radius: 0 8px 8px 0; color: #555; }
.chat-msg.bot .bubble hr { border: none; border-top: 1px solid #eee; margin: 14px 0; }
.chat-msg.bot .bubble a { color: #FF643C; text-decoration: none; font-weight: 500; }
.chat-msg.bot .bubble a:hover { text-decoration: underline; }
.chat-msg.bot .bubble img { max-width: 100%; border-radius: 10px; margin: 8px 0; box-shadow: 0 2px 8px rgba(0,0,0,.06); }

/* ─── Chat Options (klickbare Buttons) ─── */
.chat-options { display: flex; flex-direction: column; gap: 6px; margin-top: 8px; }
.chat-option { display: flex; align-items: center; gap: 10px; padding: 8px 14px; background: #fff; border: 1px solid #e0e3e6; border-radius: 10px; cursor: pointer; font-size: .88rem; color: #1d1d1f; transition: all .15s; }
.chat-option:hover { background: #f3f5f7; border-color: #FF643C; }
.chat-option:active { transform: scale(.97); }
.chat-option .opt-box { width: 18px; height: 18px; border: 2px solid #FF643C; border-radius: 4px; flex-shrink: 0; transition: all .1s; }
.chat-option:hover .opt-box { background: #FF643C; }



/* --- Chat Sidebar --- */
.chat-sidebar { width: 0; overflow: hidden; background: #fff; color: #222; display: flex; flex-direction: column; padding: 0; transition: width .3s cubic-bezier(.4,0,.2,1); flex-shrink: 0; border-right: 1px solid #eef0f2; }
.chat-sidebar.open { width: 240px; padding: 14px; }
.chat-sidebar-header { display: flex; align-items: center; gap: 8px; margin-bottom: 16px; }
.chat-sidebar-header .new-chat-btn { flex:1; background: #222; border: none; color: #fff; border-radius: 10px; padding: 10px 12px; cursor: pointer; font-size: .85rem; display:flex; align-items:center; justify-content:center; gap:8px; font-weight: 500; transition: background .2s; }
.chat-sidebar-header .new-chat-btn:hover { background: #000; }
.chat-sidebar-header .close-sidebar-btn { background: none; border: none; color: #999; font-size: 1.4rem; cursor: pointer; padding: 4px; border-radius: 6px; transition: all .2s; }
.chat-sidebar-header .close-sidebar-btn:hover { background: #f3f4f6; color: #222; }
.chat-sidebar-list { flex:1; overflow-y:auto; display:flex; flex-direction:column; gap:2px; }
.chat-sidebar-list .chat-item { padding: 10px 12px; border-radius: 8px; cursor: pointer; font-size: .82rem; color: #444; display:flex; align-items:center; gap:10px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; position:relative; transition: all .15s; }
.chat-sidebar-list .chat-item:hover { background: #f3f4f6; color: #222; }
.chat-sidebar-list .chat-item.active { background: #eef0f2; color: #111; font-weight: 600; }
.chat-sidebar-list .chat-item .del { position:absolute; right:10px; display:none; color:#ccc; font-size:.85rem; transition: color .15s; }
.chat-sidebar-list .chat-item:hover .del { display:block; }
.chat-sidebar-list .chat-item .del:hover { color: #e34; }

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
  .ai-fab-btn .robot-face { width: 44px; height: 48px; }
  .ai-fab-btn .robot-face svg { width: 44px; height: 48px; }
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
  .ai-fab-btn .robot-face { width: 38px; height: 42px; }
  .ai-fab-btn .robot-face svg { width: 38px; height: 42px; }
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

<div class="ai-pointer" id="aiPointer" style="display:none;">
  <div class="ai-pointer-text"><span class="sparkle">&#x2728;</span> Hey, klick mich! <span class="sparkle">&#x2728;</span></div>
  <div class="ai-pointer-arrow"><svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M12 3v18M5 14l7 7 7-7" stroke="#FF643C" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
</div>

<style>
.ai-pointer { position: fixed; bottom: 142px; right: 30px; z-index: 9998; display: flex; flex-direction: column; align-items: flex-end; gap: 6px; animation: pointerBounce 2s ease-in-out infinite; }
.ai-pointer-text { background: linear-gradient(135deg, #FF643C, #FF8A5C); color: #fff; padding: 10px 18px; border-radius: 14px 14px 4px 14px; font-size: .9rem; font-weight: 500; box-shadow: 0 6px 20px rgba(255,100,60,.3); white-space: nowrap; letter-spacing: -.01em; }
.ai-pointer-text .sparkle { display: inline-block; animation: sparklePop 1.5s ease-in-out infinite; }
.ai-pointer-text .sparkle:last-child { animation-delay: .75s; }
@keyframes sparklePop { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.25); } }
.ai-pointer-arrow { margin-right: 10px; animation: arrowBob 1s ease-in-out infinite; display: flex; align-items: center; }
@keyframes arrowBob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(6px); } }
@keyframes pointerBounce { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
</style>

<div class="ai-fab" id="aiFab" onclick="onFabClick()">
  <button class="ai-fab-btn">
    <div class="robot-face" id="robotFace">
      <svg viewBox="0 -15 44 73" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="20" y="-6" width="4" height="16" rx="1" fill="#d3d7dc" stroke="#8a9299" stroke-width=".8"/>
        <circle cx="22" cy="-8" r="5" fill="#b0b6bc" stroke="#8a9299" stroke-width=".8"/>
        <circle cx="22" cy="-8" r="2.5" fill="#FFD700">
          <animate attributeName="opacity" values="1;.3;1" dur="1.5s" repeatCount="indefinite"/>
        </circle>
        <path d="M 8,10 Q 8,6 12,6 L 32,6 Q 36,6 36,10 L 36,46 C 36,48 34,50 32,50 L 12,50 C 10,50 8,48 8,46 Z" fill="#d3d7dc" stroke="#8a9299" stroke-width="1.2"/>
        <rect x="10" y="12" width="24" height="16" rx="2" fill="#3a3a3a" stroke="#555" stroke-width="1"/>
        <rect x="12" y="14" width="10" height="12" rx="1.5" fill="#FFD700"/>
        <rect x="16" y="18" width="3" height="4" rx=".8" fill="#222" class="eye-pupil"/>
        <rect x="24" y="14" width="10" height="12" rx="1.5" fill="#FFD700"/>
        <rect x="28" y="18" width="3" height="4" rx=".8" fill="#222" class="eye-pupil"/>
        <rect class="eye-lid" id="lidL" x="12" y="14" width="10" height="12" rx="1.5" fill="#d3d7dc" style="animation-delay:0s;"/>
        <rect class="eye-lid" id="lidR" x="24" y="14" width="10" height="12" rx="1.5" fill="#d3d7dc" style="animation-delay:.15s;"/>
        <rect x="10" y="34" width="24" height="12" rx="2" fill="#fff" stroke="#8a9299" stroke-width="1.2"/>
        <line x1="13.6" y1="34" x2="13.6" y2="46" stroke="#222" stroke-width="1" stroke-linecap="round"/>
        <line x1="18.2" y1="34" x2="18.2" y2="46" stroke="#222" stroke-width="1" stroke-linecap="round"/>
        <line x1="22.8" y1="34" x2="22.8" y2="46" stroke="#222" stroke-width="1" stroke-linecap="round"/>
        <line x1="27.4" y1="34" x2="27.4" y2="46" stroke="#222" stroke-width="1" stroke-linecap="round"/>
        <line x1="32" y1="34" x2="32" y2="46" stroke="#222" stroke-width="1" stroke-linecap="round"/>
        <rect id="mouthOpenOverlay" x="10" y="34" width="24" height="0" rx="2" fill="#111"/>
        <circle cx="7" cy="24" r="2.5" fill="#b0b6bc" stroke="#8a9299" stroke-width=".8"/>
        <circle cx="37" cy="24" r="2.5" fill="#b0b6bc" stroke="#8a9299" stroke-width=".8"/>
      </svg>
    </div>
  </button>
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
let currentCertId = null;
let currentCompletedIds = [];
let chats = JSON.parse(localStorage.getItem('ai_chats')) || [];
const chatBox = document.getElementById('chatBox');
const userInput = document.getElementById('userInput');

// ─── Lustige Sprüche für den FAB ───
var fabClicked = false;
var blinkInterval = null;
var activeStream = null;
var activeStreamContent = '';
var activeStreamBotDiv = null;
var mouthInterval = null;

function startFab() {
  // Pointer nach 2s einblenden
  setTimeout(function(){
    if (fabClicked) return;
    document.getElementById('aiPointer').style.display = 'flex';
  }, 2000);
  // Blinzeln starten
  blinkInterval = setInterval(function(){
    document.getElementById('robotEyeL').classList.add('blink');
    document.getElementById('robotEyeR').classList.add('blink');
    setTimeout(function(){
      document.getElementById('robotEyeL').classList.remove('blink');
      document.getElementById('robotEyeR').classList.remove('blink');
    }, 100);
  }, 6000);
}

function onFabClick() {
  if (document.getElementById('chatOverlay').classList.contains('open')) {
    closeChat();
    return;
  }
  fabClicked = true;
  document.getElementById('aiPointer').style.display = 'none';
  if (blinkInterval) clearInterval(blinkInterval);
  openChat();
}

startFab();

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
  // Alten Stream abbrechen falls noch aktiv
  if (activeStream) { activeStream.close(); activeStream = null; robotMouthStop(); }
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

function openChat() {
  document.getElementById('chatOverlay').classList.add('open');
  document.getElementById('chatBackdrop').classList.add('open');
  document.getElementById('chatSidebar').classList.remove('open');
  // Bei aktivem Stream: DOM nicht neu laden (sonst verschwindet die live-Nachricht)
  if (activeStream) {
    chatBox.scrollTop = chatBox.scrollHeight;
    robotMouthStop(); // Mund aus, Chat ist offen
    return;
  }
  if(chats.length===0) newChat();
  else if(!currentChatId) loadChat(chats[0].id);
  else loadChatMessages(currentChatId);
}

function closeChat() {
  fabClicked = false;
  document.getElementById('chatOverlay').classList.remove('open');
  document.getElementById('chatBackdrop').classList.remove('open');
  document.getElementById('chatSidebar').classList.remove('open');
  // Mund-Bewegung starten wenn noch Stream aktiv
  if (activeStream) robotMouthStart();
}

function addBotMsg(text) {
  var div = document.createElement('div');
  div.className = 'chat-msg bot';
  div.innerHTML = '<div class="avatar bot"><i class="fa fa-robot"></i></div><div class="bubble">'+DOMPurify.sanitize(marked.parse(text))+'</div>';
  chatBox.appendChild(div);
}

// ─── FAB-Roboter-Mund (Bender-Style) ───
function robotMouthStart() {
  robotMouthStop(); // alten Interval killen
  mouthInterval = setInterval(function(){
    var mouth = document.getElementById('mouthOpenOverlay');
    if (!mouth) return;
    // Zufällige Mundhöhe zwischen 4 und 16 (Bender-artig)
    var h = 4 + Math.floor(Math.random() * 13);
    mouth.setAttribute('height', h);
    mouth.setAttribute('y', 46 - h);
  }, 120);
}

function robotMouthStop() {
  if (mouthInterval) {
    clearInterval(mouthInterval);
    mouthInterval = null;
  }
  var mouth = document.getElementById('mouthOpenOverlay');
  if (mouth) {
    mouth.setAttribute('height', 0);
    mouth.setAttribute('y', 34);
  }
}

function addUserMsg(text) {
  var div = document.createElement('div');
  div.className = 'chat-msg user';
  div.innerHTML = '<div class="avatar user"><i class="fa fa-user"></i></div><div class="bubble">'+DOMPurify.sanitize(text.replace(/\n/g,'<br>'))+'</div>';
  chatBox.appendChild(div);
}

function addMsg(role,text) {
  if(role==='assistant') addBotMsg(text);
  else addUserMsg(text);
}

function sendMessage() {
  var msg = userInput.value.trim();
  if(!msg) return;
  // Alten Stream abbrechen falls noch aktiv
  if (activeStream) { activeStream.close(); activeStream = null; }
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
  botDiv.innerHTML = '<div class="avatar bot"><i class="fa fa-robot"></i></div><div class="bubble"><span class="typing-dot"></span><span class="typing-dot"></span><span class="typing-dot"></span></div>';
  chatBox.appendChild(botDiv);
  var contentDiv = botDiv.querySelector('.bubble');
  var fullResponse = '';
  chatBox.scrollTop = chatBox.scrollHeight;

  // History wird serverseitig aus PHP-Session geladen – kein GET-Geschwafel
  activeStream = new EventSource('sse_endpoint.php?session_id='+encodeURIComponent(currentChatId)+'&message='+encodeURIComponent(msg));
  activeStreamContent = '';
  activeStreamBotDiv = botDiv;
  robotMouthStart(); // Mund-animation starten
  activeStream.onmessage = function(e) {
    if(e.data==='[DONE]') {
      activeStream.close();
      activeStream = null;
      robotMouthStop();
      chat.messages.push({role:'assistant',content:fullResponse});
      saveToStorage();
      // Tool-Ergebnis-Widgets rendern (nachdem der Stream vollständig ist)
      renderToolResultWidgets(fullResponse, botDiv);
      return;
    }
    try {
      var d = JSON.parse(e.data);
      if(d.error) { contentDiv.innerHTML='<span style="color:red;">Fehler: '+DOMPurify.sanitize(d.error)+'</span>'; activeStream.close(); activeStream = null; robotMouthStop(); return; }
      if(d.content) {
        fullResponse+=d.content;
        activeStreamContent = fullResponse;
        // Zeige den Text ohne [OPTIONS]-Block
        var cleanHtml = fullResponse;
        var optMatchFinal = cleanHtml.match(/\[OPTIONS\][\s\S]*?\[\/OPTIONS\]/i);
        if (optMatchFinal) cleanHtml = cleanHtml.replace(optMatchFinal[0], '');
        // Auch rohe Optionszeilen ohne [OPTIONS]-Tags entfernen
        // Erkennt: "- Label|search_modules{...}" oder "-  Label|get_modules_by_sdg{...}"
        cleanHtml = cleanHtml.replace(/^[-*]\s+.+?\|(\w+\s*\{[^}]*\})\s*$/gm, '');
        contentDiv.innerHTML=DOMPurify.sanitize(marked.parse(cleanHtml));
        // [OPTIONS]-Buttons rendern (einmalig, am Ende)
        if (fullResponse.indexOf('[/OPTIONS]') > -1 && !botDiv.querySelector('.chat-options')) {
          var o = fullResponse.match(/\[OPTIONS\]([\s\S]*?)\[\/OPTIONS\]/i);
          if (o) renderOptions(o[1], botDiv);
        }
        // PDF-Download-Button im Chat anzeigen wenn Tool-Ergebnis erkannt
        if (fullResponse.indexOf('Lernplan erstellt') > -1 || fullResponse.indexOf('PDF-Button') > -1) {
          if (!currentCertId) currentCertId = 1;
          renderPdfButtonInChat(botDiv, currentCertId, currentCompletedIds);
        }
        // Fallback: [TOOL_CALLS] im Streaming-Text als Buttons rendern
        if (fullResponse.indexOf('[/TOOL_CALLS]') < 0 && fullResponse.match(/\[TOOL_CALLS\]\w+\{[^}]*\}/)) {
          if (!botDiv.querySelector('.chat-options')) {
            renderOptionsFromStream(fullResponse, botDiv);
          }
        }
        chatBox.scrollTop=chatBox.scrollHeight;
      }
    } catch(e) { console.error('SSE err',e); }
  };
  activeStream.onerror = function() { 
    if (activeStream) { activeStream.close(); activeStream = null; }
    robotMouthStop();
    if(!fullResponse) contentDiv.innerHTML='Fehler: Verbindung zum Server fehlgeschlagen.'; 
  };
}

userInput.addEventListener('keydown',function(e){if(e.key==='Enter')sendMessage();});

// ─── PDF-Lernplan Download ───
function downloadPlanPdf() {
  if (!currentCertId) return;
  // Prüfe ob es String-Codes oder Zahlen-IDs sind
  var hasStringCodes = currentCompletedIds.some(function(id) { return typeof id === 'string' || id.toString().match(/[A-Z]/); });
  if (hasStringCodes) {
    var codes = currentCompletedIds.join('|');
    window.open('/local/ai_system/download_plan.php?cert_id='+currentCertId+'&codes='+encodeURIComponent(codes));
  } else {
    var ids = currentCompletedIds.join(',');
    window.open('/local/ai_system/download_plan.php?cert_id='+currentCertId+'&completed='+ids);
  }
}

function showPdfButton(certId, completedIds) {
  currentCertId = certId;
  if (completedIds && completedIds.length > 0) currentCompletedIds = completedIds;
  var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
  if (lastBot) renderPdfButtonInChat(lastBot, certId);
}

// ─── Clickable Chat Options ───
function renderOptions(optText, parentEl) {
  var lines = optText.split('\n');
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;
  if (bubble.querySelector('.chat-options')) return;
  var optDiv = document.createElement('div');
  optDiv.className = 'chat-options';
  var count = 0;
  lines.forEach(function(line) {
    var trimmed = line.trim().replace(/^[-*]\s*/, '');
    if (!trimmed) return;
    var sep = trimmed.indexOf('|');
    var label = sep > -1 ? trimmed.substring(0, sep).trim() : trimmed;
    // Markdown aus Button-Label entfernen (**text**, *text*, `code`, [link](url), ###)
    label = label.replace(/\*\*(.+?)\*\*/g, '$1')
                 .replace(/\*(.+?)\*/g, '$1')
                 .replace(/__(.+?)__/g, '$1')
                 .replace(/_(.+?)_/g, '$1')
                 .replace(/`(.+?)`/g, '$1')
                 .replace(/\[(.+?)\]\([^)]+\)/g, '$1')
                 .replace(/^#{1,6}\s+/gm, '')
                 .trim();
    var action = sep > -1 ? trimmed.substring(sep + 1).trim() : trimmed;
    if (count >= 4) return;
    var btn = document.createElement('div');
    btn.className = 'chat-option';
    btn.innerHTML = '<div class="opt-box"></div><span>' + DOMPurify.sanitize(label) + '</span>';
    btn.onclick = function() { clickOption(action, label); };
    optDiv.appendChild(btn);
    count++;
  });
  if (count > 0) bubble.appendChild(optDiv);
}

function renderPdfButtonInChat(parentEl, certId) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;
  if (bubble.querySelector('.chat-option.pdf-dl')) return;
  currentCertId = certId;
  var btn = document.createElement('div');
  btn.className = 'chat-option pdf-dl';
  btn.innerHTML = '<div class="opt-box" style="background:#FF643C;border-color:#FF643C;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;">⬇</div><span><strong>Lernplan als PDF herunterladen</strong></span>';
  btn.onclick = function() { downloadPlanPdf(); };
  var wrap = document.createElement('div');
  wrap.className = 'chat-options';
  wrap.appendChild(btn);
  var firstOpt = bubble.querySelector('.chat-options');
  if (firstOpt) {
    bubble.insertBefore(wrap, firstOpt);
  } else {
    bubble.appendChild(wrap);
  }
  // Zusätzlich: Diagramm-Button (nur wenn completedIds vorhanden)
  if (currentCompletedIds && currentCompletedIds.length > 0) {
    var hasStringCodes = currentCompletedIds.some(function(id) {
      return typeof id === 'string' || id.toString().match(/[A-Z]/);
    });
    if (hasStringCodes) {
      var codes = currentCompletedIds.join('|');
      var btn2 = document.createElement('div');
      btn2.className = 'chat-option pdf-dl';
      btn2.innerHTML = '<div class="opt-box" style="background:#2E86AB;border-color:#2E86AB;">📊</div><span>Lernpfad-Diagramm</span>';
      btn2.onclick = function() {
        renderDiagramInChat(parentEl, currentCertId, currentCompletedIds.join('|'), '');
      };
      wrap.appendChild(btn2);
    }
  }
}

function renderDiagramInChat(parentEl, certId, plan, done) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble || bubble.querySelector('.diagram-preview')) return;
  var url = '/local/ai_system/diagram_proxy.php?cert_id=' + certId
            + '&plan=' + encodeURIComponent(plan)
            + '&done=' + encodeURIComponent(done);
  var img = document.createElement('img');
  img.className = 'diagram-preview';
  img.src = url;
  img.style.cssText = 'max-width:100%;border-radius:8px;margin-top:8px;display:block;';
  img.alt = 'Lernpfad-Diagramm';
  bubble.appendChild(img);
}

function renderOptionsFromStream(text, parentEl) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;
  var regex = /\[TOOL_CALLS\](\w+)\{[^}]*\}/g;
  var m, actions = [];
  while ((m = regex.exec(text)) !== null) {
    var full = m[0];
    var before = text.substring(0, m.index);
    var lines = before.split('\n');
    var lastLine = lines[lines.length-1].trim();
    var label = lastLine.replace(/^[-*\s→]+/, '').trim();
    // Markdown entfernen
    label = label.replace(/\*\*(.+?)\*\*/g, '$1')
                 .replace(/\*(.+?)\*/g, '$1')
                 .replace(/__(.+?)__/g, '$1')
                 .replace(/_(.+?)_/g, '$1')
                 .replace(/`(.+?)`/g, '$1')
                 .replace(/\[(.+?)\]\([^)]+\)/g, '$1')
                 .replace(/^#{1,6}\s+/gm, '')
                 .trim();
    if (label.length > 60) label = label.substring(0, 60) + '...';
    if (label && actions.length < 4) actions.push({label:label, action:full});
  }
  if (actions.length === 0) return;
  var optText = actions.map(function(a) { return '- ' + a.label + '|' + a.action; }).join('\n');
  renderOptions(optText, parentEl);
}

function clickOption(action, label) {
  // generate_plan_pdf direkt ausführen statt in den Chat zu schicken
  if (action.indexOf('generate_plan_pdf') > -1) {
    var certMatch = action.match(/cert_id["\s:=]+(\d+)/i);
    if (certMatch) currentCertId = parseInt(certMatch[1]);
    // plan_module_ids aus JSON extrahieren (alle Modul-Codes im Plan)
    var planMatch = action.match(/"plan_module_ids"\s*:\s*\[([^\]]+)\]/i);
    if (planMatch) {
      var raw = planMatch[1];
      currentCompletedIds = raw.split(',').map(function(s) {
        s = s.trim().replace(/"/g, '');
        var num = Number(s);
        return isNaN(num) ? s : num;
      });
    } else {
      // Fallback: completed_module_ids
      var idsMatch = action.match(/"completed_module_ids"\s*:\s*\[([^\]]+)\]/i);
      if (idsMatch) {
        var raw = idsMatch[1];
        currentCompletedIds = raw.split(',').map(function(s) {
          s = s.trim().replace(/"/g, '');
          var num = Number(s);
          return isNaN(num) ? s : num;
        });
      } else {
        currentCompletedIds = [];
      }
    }
    downloadPlanPdf();
    return;
  }
  userInput.value = label || action;
  sendMessage();
}

// Nachrichten auf Zertifikats-Referenzen scannen (nach jedem neuen Bot-Text)
var origAddBotMsg = addBotMsg;
addBotMsg = function(text) {
  // Zertifikats-ID aus Antwort extrahieren: "Zertifikat 1", "Zertifikat-ID: 1", "(Zertifikat 1)", etc.
  var m = text.match(/Zertifikat.*?ID\s*[:#]?\s*(\d+)|cert_id[=:]\s*(\d+)|\[CERT:(\d+)\]|Zertifikat\D*?(\d+)/i);
  if (m) {
    var id = parseInt(m[1] || m[2] || m[3] || m[4]);
    if (id > 0) showPdfButton(id, currentCompletedIds || []);
  }
  // PDF-Button nur anzeigen bei explizitem Tool-Ergebnis-Hinweis
  if (text.indexOf('download_url') > -1 || text.indexOf('PDF-Button') > -1 || 
      text.indexOf('Lernplan erstellt') > -1) {
    if (!currentCertId) currentCertId = 1;
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) renderPdfButtonInChat(lastBot, currentCertId);
  }
  origAddBotMsg(text);
  
  // [OPTIONS]-Block aus dem Bubble-Text entfernen (vor renderOptions)
  var optText = text;
  var optMatchFinal = optText.match(/\[OPTIONS\][\s\S]*?\[\/OPTIONS\]/i);
  if (optMatchFinal) optText = optText.replace(optMatchFinal[0], '');
  // Auch rohe Optionszeilen entfernen
  optText = optText.replace(/^[-*]\s+.+?\|(\w+\s*\{[^}]*\})\s*$/gm, '').trim();
  if (optText !== text) {
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) {
      var bubble = lastBot.querySelector('.bubble');
      if (bubble) bubble.innerHTML = DOMPurify.sanitize(marked.parse(optText));
    }
  }
  
  // [OPTIONS]-Blöcke parsen (sowohl für Streaming als auch History)
  var optMatch = text.match(/\[OPTIONS\]([\s\S]*?)\[\/OPTIONS\]/i);
  if (optMatch) {
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) renderOptions(optMatch[1], lastBot);
  }
  // [DIAGRAM]-Tag parsen: [DIAGRAM]cert_id=1&plan=CODE1|CODE2&done=CODE1[/DIAGRAM]
  var diagMatch = text.match(/\[DIAGRAM\]cert_id=(\d+)(?:&plan=([^\]]+))?(?:&done=([^\]]+))?\[\/DIAGRAM\]/i);
  if (diagMatch) {
    var dCertId = diagMatch[1];
    var dPlan = diagMatch[2] || '';
    var dDone = diagMatch[3] || '';
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) renderDiagramInChat(lastBot, dCertId, dPlan, dDone);
  }
  // Fallback: [TOOL_CALLS] im Text automatisch als Buttons rendern
  var tcRegex = /\[TOOL_CALLS\](\w+)\{[^}]*\}/g;
  var tcMatch;
  var tcActions = [];
  while ((tcMatch = tcRegex.exec(text)) !== null) {
    var full = tcMatch[0];
    var funcName = tcMatch[1];
    // Nur wenn nicht schon als [OPTIONS] gerendert
    if (full.length > 20) continue; // Sicherheit
    // Aus dem Kontext davor einen Label extrahieren
    var before = text.substring(0, tcMatch.index);
    var lines = before.split('\n');
    var lastLine = lines[lines.length-1].trim();
    var label = lastLine.replace(/^[-*\s→]+/, '').trim();
    // Markdown entfernen
    label = label.replace(/\*\*(.+?)\*\*/g, '$1')
                 .replace(/\*(.+?)\*/g, '$1')
                 .replace(/__(.+?)__/g, '$1')
                 .replace(/_(.+?)_/g, '$1')
                 .replace(/`(.+?)`/g, '$1')
                 .replace(/\[(.+?)\]\([^)]+\)/g, '$1')
                 .replace(/^#{1,6}\s+/gm, '')
                 .trim();
    if (label.length > 60) label = label.substring(0, 60) + '...';
    if (label && tcActions.length < 4) {
      tcActions.push({label: label, action: full});
    }
  }
  if (tcActions.length > 0) {
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot && !lastBot.querySelector('.chat-options')) {
      var optText = tcActions.map(function(a) { return '- ' + a.label + '|' + a.action; }).join('\n');
      renderOptions(optText, lastBot);
    }
  }
  // Letzter Fallback: Options ohne [OPTIONS]-Tags oder [TOOL_CALLS]-Prefix
  // Erkennt Zeilen wie: "- Label|search_modules{...}" oder "  - Label|get_modules_by_sdg{...}"
  var lineOptRegex = /^[-*]\s+(.+?)\|(\w+\s*\{[^}]*\})\s*$/gm;
  var lineMatch;
  var lineActions = [];
  while ((lineMatch = lineOptRegex.exec(text)) !== null) {
    var lineLabel = lineMatch[1].trim();
    var lineAction = '[TOOL_CALLS]' + lineMatch[2].trim();
    if (lineLabel && lineActions.length < 4) {
      lineActions.push({label: lineLabel, action: lineAction});
    }
  }
  if (lineActions.length > 0) {
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot && !lastBot.querySelector('.chat-options')) {
      var optText = lineActions.map(function(a) { return '- ' + a.label + '|' + a.action; }).join('\n');
      renderOptions(optText, lastBot);
    }
  }
  // Auf Tool-Ergebnisse scannen und Widgets rendern
  renderToolResultWidgets(text, lastBot || chatBox.querySelector('.chat-msg.bot:last-child'));
};

// ─── Tool-Ergebnis-Widgets ────────────────────────────────────
function renderToolResultWidgets(text, parentEl) {
  if (!text || !parentEl) return;
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;

  // Tool-Ergebnis-JSON aus dem Text parsen: "## Tool-Ergebnis: tool_name\n[{...}]"
  var resultRegex = /## Tool-Ergebnis:\s*(\w+)\s*\n([\s\S]*?)(?=\n##|\n$|$)/g;
  var m;
  var results = [];
  while ((m = resultRegex.exec(text)) !== null) {
    var toolName = m[1];
    var jsonStr = m[2].trim();
    try {
      var data = JSON.parse(jsonStr);
      results.push({tool: toolName, data: data, raw: m[0]});
    } catch(e) { /* nicht-parsbares JSON ignorieren */ }
  }

  results.forEach(function(r) {
    var widget = null;
    if (r.tool === 'compare_modules' && Array.isArray(r.data)) {
      widget = renderCompareTable(r.data);
    } else if (r.tool === 'certificate_dashboard' && Array.isArray(r.data)) {
      widget = renderCertificateDashboard(r.data);
    } else if (r.tool === 'calculate_workload' && r.data && r.data.details) {
      widget = renderWorkloadWidget(r.data);
    } else if (r.tool === 'get_modules_by_semester' && Array.isArray(r.data)) {
      widget = renderSemesterList(r.data);
    } else if (r.tool === 'save_learning_path' && r.data && r.data.id) {
      widget = renderSaveConfirm(r.data);
    }

    if (widget) {
      bubble.appendChild(widget);
      // Roh-JSON im Bubble-Text ausblenden
      var rawText = bubble.innerHTML;
      bubble.innerHTML = rawText.replace(r.raw, '');
    }
  });
}

function renderCompareTable(modules) {
  var div = document.createElement('div');
  div.className = 'widget-compare';
  div.style.cssText = 'margin-top:12px;overflow-x:auto;background:#f8f9fa;border-radius:10px;padding:0;';
  var html = '<table style="width:100%;border-collapse:collapse;font-size:12px;">';
  html += '<tr style="background:#003f74;color:#fff;">';
  html += '<th style="padding:8px 10px;text-align:left;">Modul</th>';
  html += '<th style="padding:8px 10px;text-align:left;">Typ</th>';
  html += '<th style="padding:8px 10px;text-align:center;">ECTS</th>';
  html += '<th style="padding:8px 10px;text-align:left;">Uni</th>';
  html += '<th style="padding:8px 10px;text-align:center;">SDG</th>';
  html += '<th style="padding:8px 10px;text-align:left;">Prüfung</th>';
  html += '</tr>';
  modules.forEach(function(m) {
    html += '<tr style="border-bottom:1px solid #e9ecef;">';
    html += '<td style="padding:8px 10px;"><strong>' + DOMPurify.sanitize(m.module_code || '') + '</strong><br><span style="color:#555;font-size:11px;">' + DOMPurify.sanitize((m.module_name || '').substring(0, 50)) + '</span></td>';
    html += '<td style="padding:8px 10px;">' + DOMPurify.sanitize(m.course_type || '-') + '</td>';
    html += '<td style="padding:8px 10px;text-align:center;font-weight:bold;">' + (m.ects_credits || '-') + '</td>';
    html += '<td style="padding:8px 10px;font-size:11px;">' + DOMPurify.sanitize(m.origin_university || '-') + '</td>';
    html += '<td style="padding:8px 10px;text-align:center;">' + DOMPurify.sanitize((m.sdg_name || '').substring(0, 12)) + '</td>';
    html += '<td style="padding:8px 10px;font-size:11px;">' + DOMPurify.sanitize((m.exam_type || '-').substring(0, 25)) + '</td>';
    html += '</tr>';
  });
  html += '</table>';
  div.innerHTML = html;
  return div;
}

function renderCertificateDashboard(certs) {
  var div = document.createElement('div');
  div.className = 'widget-dashboard';
  div.style.cssText = 'margin-top:12px;display:flex;flex-direction:column;gap:10px;';
  certs.forEach(function(c) {
    var pct = c.progress_percent || 0;
    var barColor = pct >= 100 ? '#1B6B2E' : pct >= 50 ? '#FF8C00' : '#B33A3A';
    var card = document.createElement('div');
    card.style.cssText = 'background:#f8f9fa;border-radius:8px;padding:10px;';
    card.innerHTML = '<div style="display:flex;justify-content:space-between;margin-bottom:4px;">'
      + '<strong style="font-size:13px;">' + DOMPurify.sanitize(c.name) + '</strong>'
      + '<span style="font-size:12px;font-weight:bold;color:' + barColor + ';">' + c.completed_ects + '/' + c.required_ects + ' ECTS</span>'
      + '</div>'
      + '<div style="height:8px;background:#e9ecef;border-radius:4px;overflow:hidden;margin-bottom:2px;">'
      + '<div style="height:100%;width:' + pct + '%;background:' + barColor + ';border-radius:4px;transition:width .5s;"></div>'
      + '</div>'
      + '<div style="display:flex;justify-content:space-between;font-size:10px;color:#666;">'
      + '<span>' + (pct >= 100 ? '✅ Erreicht!' : '❌ Noch ' + c.missing_ects + ' ECTS fehlen') + '</span>'
      + '<span>' + pct + '%</span>'
      + '</div>';
    div.appendChild(card);
  });
  return div;
}

function renderWorkloadWidget(data) {
  var div = document.createElement('div');
  div.className = 'widget-workload';
  div.style.cssText = 'margin-top:12px;background:#f8f9fa;border-radius:10px;padding:12px;';
  var html = '<div style="display:flex;gap:12px;margin-bottom:10px;flex-wrap:wrap;">';
  html += '<div style="flex:1;min-width:80px;text-align:center;background:#fff;border-radius:8px;padding:8px;box-shadow:0 1px 3px rgba(0,0,0,.06);">';
  html += '<div style="font-size:20px;font-weight:bold;color:#003f74;">' + data.total_ects + '</div>';
  html += '<div style="font-size:10px;color:#666;">ECTS gesamt</div></div>';
  html += '<div style="flex:1;min-width:80px;text-align:center;background:#fff;border-radius:8px;padding:8px;box-shadow:0 1px 3px rgba(0,0,0,.06);">';
  html += '<div style="font-size:20px;font-weight:bold;color:#FF643C;">' + data.weekly_hours_avg + '</div>';
  html += '<div style="font-size:10px;color:#666;">h/Woche (' + data.weeks + ' Wo.)</div></div>';
  html += '</div>';
  if (data.details) {
    html += '<div style="font-size:11px;font-weight:bold;color:#555;margin-bottom:4px;">Aufschlüsselung:</div>';
    data.details.forEach(function(d) {
      html += '<div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #eee;font-size:11px;">'
        + '<span>' + DOMPurify.sanitize(d.module_code) + ' — ' + DOMPurify.sanitize((d.module_name||'').substring(0,40)) + '</span>'
        + '<span style="font-weight:bold;">' + d.weekly_hours + ' h/Wo</span>'
        + '</div>';
    });
  }
  html += '</div>';
  div.innerHTML = html;
  return div;
}

function renderSemesterList(modules) {
  var div = document.createElement('div');
  div.className = 'widget-semester';
  div.style.cssText = 'margin-top:12px;display:flex;flex-direction:column;gap:6px;';
  modules.forEach(function(m) {
    var typeColor = '#003f74';
    if (m.course_type === 'Challenge') typeColor = '#FF643C';
    else if (m.course_type === 'Grundlage') typeColor = '#1B6B2E';
    else if (m.course_type === 'Vertiefung') typeColor = '#2E86AB';
    var card = document.createElement('div');
    card.style.cssText = 'display:flex;align-items:center;gap:10px;background:#f8f9fa;border-radius:8px;padding:8px 10px;font-size:12px;';
    card.innerHTML = '<span style="background:' + typeColor + ';color:#fff;border-radius:4px;padding:2px 6px;font-size:9px;font-weight:bold;white-space:nowrap;">' + DOMPurify.sanitize(m.course_type || '') + '</span>'
      + '<strong>' + DOMPurify.sanitize(m.module_code || '') + '</strong>'
      + '<span style="color:#555;flex:1;">' + DOMPurify.sanitize((m.module_name||'').substring(0, 45)) + '</span>'
      + '<span style="font-weight:bold;color:#003f74;">' + (m.ects_credits || '-') + ' ECTS</span>'
      + '<span style="color:#666;font-size:11px;">' + DOMPurify.sanitize(m.origin_university || '') + '</span>';
    div.appendChild(card);
  });
  return div;
}

function renderSaveConfirm(data) {
  var div = document.createElement('div');
  div.className = 'widget-save-confirm';
  div.style.cssText = 'margin-top:10px;background:#e8f5e9;border-radius:8px;padding:10px;display:flex;align-items:center;gap:8px;font-size:13px;';
  div.innerHTML = '<span style="font-size:18px;">✅</span> <span><strong>Lernpfad gespeichert!</strong> ID: ' + data.id + ' — ' + DOMPurify.sanitize(data.label || '') + '</span>';
  return div;
}
</script>
</body>
</html>
