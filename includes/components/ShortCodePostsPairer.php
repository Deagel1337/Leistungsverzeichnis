<?php

namespace Yehor\Leistungsverzeichnis\components;

use Yehor\Leistungsverzeichnis\Msi_Json_Storage;

class ShortCodePostsPairer {
    private $json_storage;
    private $posts = [];
    private $short_codes = [];

    public function __construct(Msi_Json_Storage $json_storage,$posts, $short_codes) {
        $this->json_storage = $json_storage;
        $this->posts = $posts;
        $this->short_codes = $short_codes;
    }

    private function pair_short_code_and_post($short_code, $post): bool {
        if ($short_code && $post) {
            $short_code_post_pair = [
                'short_code' => $short_code,
                'post'       => $post,
            ];

            $this->json_storage->save_short_code_and_post_pair($short_code_post_pair);

            return true;
        }

        return false;
    }

    private function unpair_short_code_and_post($short_code): bool {
        return $this->json_storage->delete_short_code_post_pair($short_code);
    }

    public function get_short_code_post_pair($short_code) {
        return $this->json_storage->get_short_code_pair($short_code);
    }

    public function render_short_code_post_pairer_component() {
        echo '<div>';
        echo '<h2>Shortcode und Beitrag Paare einteilen</h2>';
        echo '<form method="POST" action="">';
        echo '<label for="short_code">Shortcode:</label>';
        echo '<select name="short_code" id="short_code">';
        foreach ($this->short_codes as $short_code) {
            echo '<option value="' . esc_attr($short_code) . '">' . esc_html($short_code) . '</option>';
        }
        echo '</select>';
        echo '<label for="post">Beitrag:</label>';
        echo '<select name="post" id="post">';
        foreach ($this->posts as $post) {
            echo '<option value="' . esc_attr($post->ID) . '">' . esc_html($post->post_title) . '</option>';
        }
        echo '</select>';
        echo '<input type="submit" value="Paar erstellen">';
        echo '</form>';
        echo '</div>';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $short_code = sanitize_text_field($_POST['short_code']);
            $post_id    = intval($_POST['post']);

            $post = get_post($post_id);
            if ($short_code && $post) {
                if ($this->pair_short_code_and_post($short_code, $post)) {
                    echo '<p>Das Paar wurde erfolgreich erstellt.</p>';
                } else {
                    echo '<p>Fehler beim Erstellen des Paares.</p>';
                }
            } else {
                echo '<p>Ungültiger Shortcode oder Beitrag.</p>';
            }
        }
    }

    public function render_short_code_post_pair() {
        $short_code_posts_pairs = $this->json_storage->get_all_short_code_post_pairs();
        if(!empty($short_code_posts_pairs)) {
            foreach($short_code_posts_pairs as $pair) {
                $post = get_post($pair['post']);
                $short_code = $pair['short_code'];
                
                if(!$short_code || !$post) {
                    continue; // Shortcode existiert nicht mehr
                }
                
                echo '<div>';
                echo '<h3>Shortcode: ' . esc_html($pair['short_code']) . '</h3>';
                echo '<p>Beitrag: ' . esc_html($pair['post']->post_title) . '</p>';
                echo '</div>';
            }
        } else {
            echo '<p>Keine Paare gefunden.</p>';
        }

    }
}