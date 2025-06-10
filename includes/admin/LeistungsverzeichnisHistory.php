<?php
namespace Yehor\Leistungsverzeichnis\admin;

use Yehor\Leistungsverzeichnis\components\ShortCodePostsPairer;
use Yehor\Leistungsverzeichnis\Msi_Json_Storage;

// Sicherheitscheck
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Gibt die importierte JSON-History im Adminbereich aus
 */
function msi_render_json_history_box() {
    $items = get_option('leistungsverzeichnis_json', []);

    echo '<div class="json-history-container" style="margin-bottom: 20px;">';
    echo '<h2 style="cursor: pointer; background: #f1f1f1; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">Importiertes Leistungsverzeichnis</h2>';

    if (!empty($items)) {
        echo '<ul class="json-history-list" style="list-style-type: none; padding: 0; display: none;">';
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
        echo '</div>';
    } else {
        echo '<p>Keine Einträge vorhanden.</p>';
        echo '<p>Bitte die JSON API aufrufen.</p>';
    }

    echo '</div>';
}

// CSS, um ein Element aufklappbar zu machen
add_action('admin_footer', function () {
    ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const headers = document.querySelectorAll('.json-history-container h2');
            headers.forEach(header => {
                header.addEventListener('click', function () {
                    const list = this.nextElementSibling;
                    if (list.style.display === 'none' || list.style.display === '') {
                        list.style.display = 'block';
                    } else {
                        list.style.display = 'none';
                    }
                });
            });
        });
    </script>
    <?php
});

add_action('admin_head', function () {
    ?>
    <style>
        .json-history-container h2 {
            cursor: pointer;
            background-color: #f1f1f1;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin: 0;
        }

        .json-history-container h2:hover {
            background-color: #e1e1e1;
        }

        .json-history-list {
            margin-top: 10px;
        }
    </style>
    <?php
});

function render_group_of_posts_by_categories() {
    // Hole die Unterkategorien von "Leistungen"
    $categories = get_leistungen_subcategories();

    // Überprüfen, ob Kategorien vorhanden sind
    if (!empty($categories)) {
        // Formular anzeigen
        echo '<form method="post" style="margin-bottom: 20px;">';
        echo '<label for="category_filter">Kategorie auswählen:</label>';
        echo '<select id="category_filter" name="category_filter" style="margin-left: 10px; padding: 5px;">';
        echo '<option value="">Alle Kategorien</option>';

        foreach ($categories as $category) {
            $selected = (isset($_POST['category_filter']) && $_POST['category_filter'] == $category) ? 'selected' : '';
            echo '<option value="' . esc_attr($category) . '" ' . $selected . '>' . esc_html($category) . '</option>';
        }

        echo '</select>';
        echo '<button type="submit" style="margin-left: 10px; padding: 5px 10px;">Filtern</button>';
        echo '</form>';

        // Beiträge basierend auf der ausgewählten Kategorie abrufen
        $selected_category = isset($_POST['category_filter']) ? sanitize_text_field($_POST['category_filter']) : null;

        if ($selected_category) {
            // Nur die ausgewählte Kategorie anzeigen
            echo '<div class="leistungsverzeichnis-categories">';
            echo '<ul style="list-style: none; padding-left: 0;">';

            echo '<li style="margin-bottom: 20px;">';
            echo '<h2>' . esc_html($selected_category) . '</h2>';
            echo '<ul style="list-style: none; padding-left: 0;">';

            $posts = get_posts([
                'post_type'      => 'post',
                'posts_per_page' => -1,
                'tax_query'      => [
                    [
                        'taxonomy' => 'category',
                        'field'    => 'name',
                        'terms'    => $selected_category,
                    ],
                ],
            ]);

            if (!empty($posts)) {
                foreach ($posts as $post) {
                    echo '<li>' . esc_html($post->post_title) . '</li>';
                }
            } else {
                echo '<li>Keine Beiträge in dieser Kategorie.</li>';
            }

            echo '</ul>';
            echo '</li>';
            echo '</ul>';
            echo '</div>';
        } else {
            echo '<p>Bitte wählen Sie eine Kategorie aus, um Beiträge anzuzeigen.</p>';
        }
    } else {
        echo '<p>Keine Kategorien vorhanden.</p>';
    }
}

function get_short_codes(): array {
    global $shortcode_tags; // WordPress speichert alle registrierten Shortcodes in dieser globalen Variable
    return array_keys($shortcode_tags); // Gibt die Namen aller registrierten Shortcodes zurück
}

function render_short_code_pairer_compoenet() {
    $short_codes = get_short_codes();

    $posts = get_posts([
        'post_type'      => 'post',
        'posts_per_page' => -1,
    ]);

    // Verwende die importierten Klassen
    $short_code_post_pairer = new ShortCodePostsPairer(new Msi_Json_Storage(), $posts, $short_codes, 'short_code_pairs');
    echo '<h1>Shortcode und Beitrag Paare</h1>';
    $short_code_post_pairer->handle_post_request();
    $short_code_post_pairer->handle_pair_request();
    $short_code_post_pairer->handle_all_pair_request();
    $short_code_post_pairer->handle_insert_shortcode_request();
    echo '<p>Hier können Sie Shortcodes und Beiträge paaren.</p>';
    $short_code_post_pairer->render_short_code_post_pairer_component();
    echo '<h2>Aktuelle Paare</h2>';
    $short_code_post_pairer->render_short_code_post_pair();
    echo '<h2>ShortCode in Post rendern</h2>';
    $short_code_post_pairer->render_shortcode_insertion();
}