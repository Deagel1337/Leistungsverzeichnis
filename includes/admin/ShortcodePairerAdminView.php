<?php
namespace Yehor\Leistungsverzeichnis\admin;

use Yehor\Leistungsverzeichnis\components\ShortCodePostsPairer;
use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;

// Sicherheitscheck
if (!defined('ABSPATH')) {
    exit;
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

// Funktion zum Abrufen der registrierten Shortcodes
function get_short_codes(): array {
    global $shortcode_tags; // WordPress speichert alle registrierten Shortcodes in dieser globalen Variable
    return array_keys($shortcode_tags); // Gibt die Namen aller registrierten Shortcodes zurück
}

function render_short_code_pairer_component() {
    ob_start();
    $short_codes = get_short_codes();

    $posts = get_posts([
        'post_type'      => 'post',
        'posts_per_page' => -1,
    ]);

    // Verwende die importierten Klassen
    $short_code_post_pairer = new ShortCodePostsPairer(new JsonOptionAndFileStorage(), $posts, $short_codes, 'short_code_pairs');
    echo '<h1>Shortcode und Beitrag Paare</h1>';
    
    // Handler ausführen
    $post_handled = $short_code_post_pairer->handle_post_request();
    $pair_handled = $short_code_post_pairer->handle_pair_request();
    $all_pair_handled = $short_code_post_pairer->handle_all_pair_request();
    $insert_handled = $short_code_post_pairer->handle_insert_shortcode_request();
    $delete_handled = $short_code_post_pairer->handle_delete_request(); // <-- Füge diese Zeile hinzu
    
    // Nachrichten anzeigen
    $messages = $short_code_post_pairer->get_messages();
    if (!empty($messages)) {
        foreach ($messages as $message) {
            $class = $message['type'] === 'error' ? 'notice-error' : 'notice-success';
            echo "<div class='notice {$class} is-dismissible'><p>{$message['content']}</p></div>";
        }
    }
    
    echo '<p>Hier können Sie Shortcodes und Beiträge paaren.</p>';
    echo $short_code_post_pairer->render_short_code_post_pairer_component($short_codes, $posts);
    echo '<h2>Aktuelle Paare</h2>';
    echo $short_code_post_pairer->render_short_code_post_pair();
    echo '<h2>ShortCode in Post rendern</h2>';
    echo $short_code_post_pairer->render_shortcode_insertion();

    return ob_get_clean();
}