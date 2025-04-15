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

    public function pair_short_code_and_post($short_code, $post): bool {
        if ($short_code && $post) {
            $short_code_post_pair = [
                'short_code' => $short_code,
                'post'       => $post,
            ];

            $this->json_storage->save_short_code_and_post_pair($short_code_post_pair);

            $this->short_codes = $this->filter_already_paired_short_codes($this->short_codes);
            $this->posts = $this->filter_already_paired_posts($this->posts);
            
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

    private function filter_already_paired_short_codes($short_codes): array {
        $paired_short_codes = array_column($this->json_storage->get_all_short_code_post_pairs(), 'short_code');
    
        return array_filter($short_codes, function($short_code) use ($paired_short_codes) {
            return !in_array($short_code, $paired_short_codes);
        });
    }
    
    private function filter_already_paired_posts($posts): array {
        $paired_post_ids = array_column($this->json_storage->get_all_short_code_post_pairs(), 'post');
    
        return array_filter($posts, function($post) use ($paired_post_ids) {
            return !in_array($post->ID, $paired_post_ids, true); // Strikter Vergleich
        });
    }
    
    public function render_short_code_post_pairer_component() {
        // Aktualisiere die Shortcodes und Beiträge
        $this->short_codes = $this->filter_already_paired_short_codes($this->short_codes);
        $this->posts = $this->filter_already_paired_posts($this->posts);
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
        echo '<input type="submit" value="Paar erstellen" name="create_pair">';
        echo '</form>';
        echo '</div>';

        // Formularverarbeitung
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_pair'])) {
            $short_code = sanitize_text_field($_POST['short_code']);
            $post_id    = intval($_POST['post']);

            $post = get_post($post_id);
            if ($short_code && $post) {
                if ($this->pair_short_code_and_post($short_code, $post)) {
                    // Erfolgreiches Pairing: Seite neu laden
                    echo "<p>Paar wurde erstellt</p>";
                    // Debug Informationen
                    echo "<p> Post ID: ". esc_attr($post->ID)."</p>";
                    echo "<p> Post Titel: ". esc_html($post->post_title)."</p>";
                    echo "<p> Shortcode: ". esc_html($short_code)."</p>";
                    // Aktualisiere die Shortcodes und Beiträge
                    $this->short_codes = $this->filter_already_paired_short_codes($this->short_codes);
                    $this->posts = $this->filter_already_paired_posts($this->posts);
                } else {
                    echo '<p>Fehler beim Erstellen des Paares.</p>';
                }
            } else {
                echo '<p>Ungültiger Shortcode oder Beitrag.</p>';
            }
        }

        // Erfolgsmeldung anzeigen, falls vorhanden
        if (isset($_GET['paired']) && $_GET['paired'] === 'success') {
            echo '<p>Das Paar wurde erfolgreich erstellt.</p>';
        }
    }
    
    // public function render_short_code_post_pair() {
    //     $short_code_posts_pairs = $this->json_storage->get_all_short_code_post_pairs();
    //     if(!empty($short_code_posts_pairs)) {
    //         foreach($short_code_posts_pairs as $pair) {
    //             if(!isset($pair['short_code']) || !isset($pair['post'])) {
    //                 continue; // Skip if either short_code or post is not set
    //             }

    //             $post = get_post($pair['post']);
    //             $short_code = $pair['short_code'];
                
    //             if(!$short_code || !$post) {
    //                 continue; // Shortcode existiert nicht mehr
    //             }
    //             echo '<form method="POST" action="">';
    //             echo '<div>';
    //             echo '<h3>Shortcode: ' . esc_html($pair['short_code']) . '</h3>';
    //             echo '<p>Beitrag: ' . esc_html($pair['post']->post_title) . '</p>';
    //             echo '</div>';
    //             echo '<input type="hidden" name="short_code" value="' . esc_attr($pair['short_code']) . '">';
    //             echo '<input type="hidden" name="post" value="' . esc_attr($pair['post']->ID) . '">';
    //             echo '<input type="submit" name="delete_pair" value="Paar löschen">';
    //             echo '</form>';
    //         }
    //     } else {
    //         echo '<p>Keine Paare gefunden.</p>';
    //     }
    // }
    
    public function handle_post_request() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_pair'])) {
            $short_code = sanitize_text_field($_POST['short_code']);
    
            if (!empty($short_code)) {
                $deleted = $this->json_storage->delete_short_code_post_pair($short_code);
    
                if ($deleted) {
                    // Weiterleitung nach erfolgreichem Löschen, um erneutes POST zu vermeiden
                    wp_redirect(add_query_arg('deleted', '1'));
                    exit;
                } else {
                    echo '<div class="notice notice-error"><p>Fehler beim Löschen des Paares.</p></div>';
                }
            }
        }
    }

    public function render_short_code_post_pair() {
        if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
            echo '<div class="notice notice-success"><p>Paar wurde erfolgreich gelöscht.</p></div>';
        }

        $this->handle_post_request();

        // Paare rendern
        $short_code_posts_pairs = $this->json_storage->get_all_short_code_post_pairs();

        if (!empty($short_code_posts_pairs)) {
            echo '<div class="scrollable-list">';
            foreach ($short_code_posts_pairs as $pair) {
                if (!isset($pair['short_code']) || !isset($pair['post'])) {
                    continue; // Skip if either short_code or post is not set
                }

                $post = get_post($pair['post']);
                $short_code = $pair['short_code'];

                if (!$short_code || !$post) {
                    continue; // Shortcode oder Beitrag existiert nicht mehr
                }
                echo '<div class="pair-item">';
                echo '<form method="POST" action="">';
                echo '<div>';
                echo '<h3>Shortcode: ' . esc_html($pair['short_code']) . '</h3>';
                echo '<p>Beitrag: ' . esc_html($post->post_title) . '</p>';
                echo '</div>';
                echo '<input type="hidden" name="short_code" value="' . esc_attr($pair['short_code']) . '">';
                echo '<input type="hidden" name="post" value="' . esc_attr($post->ID) . '">';
                echo '<input type="submit" name="delete_pair" value="Paar löschen">';
                echo '</form>';
                echo '</div>';
            }
            echo '</div>';

            // CSS für die Scrollbar
            echo '<style>
                .scrollable-list {
                    max-height: 300px;
                    overflow-y: auto;
                    border: 1px solid #ccc;
                    padding: 10px;
                    background: #f9f9f9;
                }
                .pair-item {
                    border-bottom: 1px solid #e1e1e1;
                    padding: 8px 0;
                }
                .pair-item form {
                    margin: 0;
                }
                .pair-item:last-child {
                    border-bottom: none;
                }
                </style>';

        } else {
            echo '<p>Keine Paare gefunden.</p>';
        }
    }
}