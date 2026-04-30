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
    $url = new moodle_url('/local/ai_mcp_chatbot/index.php');
    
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