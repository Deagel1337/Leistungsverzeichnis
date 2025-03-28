<?php
// Sicherheitscheck
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Gibt die importierte JSON-History im Adminbereich aus
 */
function msi_render_json_history_box() {
    $items = get_option('leistungsverzeichnis_json', []);

    echo '<div class="wrap">';
    echo '<h2>Importiertes Leistungsverzeichnis</h2>';

    if (!empty($items)) {
        echo '<ul style="list-style-type: none; padding: 0;">';
        foreach ($items as $item) {
            $leistung   = $item['Leistung'] ?? '-';
            $aktionen   = $item['Aktionen'] ?? '-';
            $enthalten  = !empty($item['Leistung enthalten']) ? 'Ja' : 'Nein';

            $shortcode = sprintf(
                '[modul_leistung leistung="%s" aktionen="%s" enthalten="%s"]',
                esc_attr($leistung),
                esc_attr($aktionen),
                esc_attr($enthalten)
            );

            $rendered = do_shortcode($shortcode);

            echo '<li style="border: 1px solid #ccc; padding: 10px; margin-bottom: 10px;">';
            echo 'Schnittstelle: <strong>' . esc_html($item['Schnittstelle'] ?? '-') . '</strong> – ';
            echo 'Modul: <strong>' . esc_html($item['Modul'] ?? '-') . '</strong>';
            echo '<p>Leistung: ' . esc_html($leistung) . '</p>';
            echo '<p>Aktionen: ' . esc_html($aktionen) . '</p>';
            echo '<p>Leistung enthalten: ' . esc_html($enthalten) . '</p>';
            echo '<p><code>' . esc_html($shortcode) . '</code></p>';
            echo '<div style="background: #f9f9f9; padding: 10px;">' . $rendered . '</div>';
            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p>Keine Einträge vorhanden.</p>';
        echo '<p>Bitte die JSON API aufrufen.</p>';
    }

    echo '</div>';
}
