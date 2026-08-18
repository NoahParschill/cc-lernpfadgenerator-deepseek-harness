<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Erweitert die Hauptnavigation von Moodle.
 * Fügt einen Menüpunkt für unseren KI-Chatbot hinzu.
 *
 * @param global_navigation $nav
 */
function local_ai_system_extend_navigation(global_navigation $nav) {
    // 1. Die URL zu unserer index.php
    $url = new moodle_url('/local/ai_system/index.php');
    
    // 2. Den Menüpunkt (Node) erstellen
    $node = $nav->add(
        'KI Modulpfadgenerator', // Der Text im Menü
        $url, 
        navigation_node::TYPE_CUSTOM, 
        null, 
        'ai_mcp_chatbot', 
        new pix_icon('i/bot', '') // Ein kleines Icon (Moodle bringt ein 'bot' icon oft schon mit)
    );
    
    // 3. Soll der Link auch in der flachen Navigation (Boost Theme) sichtbar sein? Ja!
    $node->showinflatnavigation = true;
}
/**
 * Seitenweiter Chatbot-Button (FAB) + Overlay auf JEDER Moodle-Seite.
 * Klick öffnet den Chat als Overlay (iframe -> index.php?embed=1).
 * Ergänzt von deepseekHarness für den Live-Betrieb auf sdg-campus.de.
 */
function local_ai_system_before_footer() {
    // Chat-Seite selbst (Embed) nicht doppelt bestücken
    if (optional_param('embed', '', PARAM_ALPHA) === '1') {
        return '';
    }
    global $PAGE;
    if (!empty($PAGE) && in_array($PAGE->pagelayout, ['embedded', 'popup', 'frametop'], true)) {
        return '';
    }
    $chat_url = new moodle_url('/local/ai_system/chat.php', ['embed' => '1']);
    $css_url = new moodle_url('/local/ai_system/widget_deepseekHarness.css');
    $js_url  = new moodle_url('/local/ai_system/widget_deepseekHarness.js');

    $html = '<link rel="stylesheet" href="' . $css_url . '">';
    $html .= '<div class="ai-widget-backdrop" id="aiWidgetBackdrop"></div>';
    $html .= '<button class="ai-widget-fab" id="aiWidgetFab" aria-label="KI Chatbot öffnen" title="KI Studienberater">';
    $html .= '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">';
    $html .= '<line x1="12" y1="2" x2="12" y2="5"/><circle cx="12" cy="1.5" r="1" fill="#fff" stroke="none"/>';
    $html .= '<rect x="5" y="6" width="14" height="12" rx="2"/>';
    $html .= '<circle cx="9" cy="11" r="1.2" fill="#fff" stroke="none"/><circle cx="15" cy="11" r="1.2" fill="#fff" stroke="none"/>';
    $html .= '<line x1="9" y1="15" x2="15" y2="15"/>';
    $html .= '<rect x="3" y="9" width="2" height="4" rx="0.5"/><rect x="19" y="9" width="2" height="4" rx="0.5"/>';
    $html .= '</svg></button>';
    $html .= '<div class="ai-widget-overlay" id="aiWidgetOverlay">';
    $html .= '<button class="ai-widget-close" id="aiWidgetClose" aria-label="Chatbot schließen">&times;</button>';
    $html .= '<div class="ai-widget-frame-wrap"><iframe id="aiWidgetFrame" title="KI Studienberater" data-src="' . $chat_url . '"></iframe></div>';
    $html .= '</div>';
    $html .= '<script src="' . $js_url . '"></script>';
    return $html;
}

/**
 * Rendert die Chat-Oberfläche als HTML (Embed- oder Vollmodus).
 * Klassische Moodle-Seite: wird von chat.php / index.php nach dem Bootstrap
 * aufgerufen; injiziert sesskey + wwwroot für chat.js.
 */
function local_ai_system_render_chat(bool $embed = false): string {
    global $CFG, $OUTPUT;
    $sesskey = sesskey();
    $wwwroot = $CFG->wwwroot;
    $ts = time();
    $embedAttr = $embed ? ' class="ai-embed"' : '';
    $overlayOpen = $embed ? ' open' : '';

    $h = '<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8">';
    $h .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    $h .= '<title>' . ($embed ? 'SDG Campus — KI Studienberater' : 'SDG Campus — KI Studienberater') . '</title>';
    $h .= '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">';
    $h .= '<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>';
    $h .= '<script src="https://cdn.jsdelivr.net/npm/dompurify@3.1.6/dist/purify.min.js"></script>';
    $h .= '<link rel="stylesheet" href="' . $wwwroot . '/local/ai_system/styles.css?v=' . $ts . '">';
    $h .= '<script>window.AI_CHAT_CONFIG = {sesskey:' . json_encode($sesskey) . ',wwwroot:' . json_encode($wwwroot) . '};</script>';
    $h .= '</head><body' . $embedAttr . '>';

    if (!$embed) {
        $h .= '<div class="chat-backdrop" id="chatBackdrop" onclick="closeChat()"></div>';
        $h .= '<div class="ai-fab" id="aiFab" onclick="onFabClick()">';
        $h .= '<button class="ai-fab-btn"><svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#111" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">';
        $h .= '<line x1="12" y1="2" x2="12" y2="5"/><circle cx="12" cy="1.5" r="1" fill="#111" stroke="none"/>';
        $h .= '<rect x="5" y="6" width="14" height="12" rx="2"/>';
        $h .= '<circle cx="9" cy="11" r="1.2" fill="#111" stroke="none"/><circle cx="15" cy="11" r="1.2" fill="#111" stroke="none"/>';
        $h .= '<line x1="9" y1="15" x2="15" y2="15"/>';
        $h .= '<rect x="3" y="9" width="2" height="4" rx="0.5"/><rect x="19" y="9" width="2" height="4" rx="0.5"/>';
        $h .= '</svg></button></div>';
    }

    $h .= '<div class="chat-overlay' . $overlayOpen . '" id="chatOverlay">';
    $h .= '<div class="chat-inner">';
    $h .= '<div class="chat-sidebar" id="chatSidebar">';
    $h .= '<div class="chat-sidebar-header">';
    $h .= '<button class="new-chat-btn" onclick="newChat()"><i class="fa fa-plus"></i> <span>Neu</span></button>';
    $h .= '<button class="chat-export-btn" onclick="exportChat()" title="Chat exportieren">📋</button>';
    $h .= '</div><div class="chat-sidebar-list" id="chatList"></div></div>';
    $h .= '<div class="chat-main">';
    $h .= '<div class="chat-overlay-header">';
    $h .= '<button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fa fa-bars"></i></button>';
    $h .= '<h2><i class="fa fa-robot"></i> KI Studienberater</h2>';
    $h .= '<button class="dark-toggle" id="darkToggle" onclick="toggleDarkMode()" title="Dark Mode"><span class="toggle-icon"></span></button>';
    $h .= '</div>';
    $h .= '<div class="chat-overlay-body" id="chatBox"></div>';
    $h .= '<div class="chat-overlay-input">';
    $h .= '<button class="voice-btn" id="voiceBtn" onclick="toggleVoice()">🎤</button>';
    $h .= '<input type="text" id="userInput" placeholder="Stelle eine Frage zum Studium..." autocomplete="off">';
    $h .= '<button onclick="sendMessage()"><i class="fa fa-paper-plane"></i></button>';
    $h .= '</div></div></div></div>';
    $h .= '<script src="' . $wwwroot . '/local/ai_system/chat.js?v=' . $ts . '"></script>';
    $h .= '</body></html>';
    return $h;
}
