<?php

namespace Yehor\Leistungsverzeichnis\components;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;

class ShortCodePostsPairer {
    private $json_storage;
    private $posts = [];
    private $short_codes = [];
    private $optionName = '';
    protected $messages = [];

    
    public function __construct(JsonOptionAndFileStorage $json_storage,$posts, $short_codes, $optionName) {
        $this->json_storage = $json_storage;
        $this->posts = $posts;
        $this->short_codes = $short_codes;
        $this->optionName = $optionName;
    }
    
    public function get_messages() {
        return $this->messages;
    }
    public function pair_short_code_and_post($short_code, $post_id): bool {
        if ($short_code && $post_id) {
            $short_code_post_pair = [
                'short_code' => $short_code,
                'post_id'       => $post_id,
            ];

            $this->json_storage->save_short_code_and_post_pair($short_code_post_pair, $this->optionName);

            $this->short_codes = $this->filter_already_paired_short_codes($this->short_codes);
            $this->posts = $this->filter_already_paired_posts($this->posts);
            
            return true;
        }

        return false;
    }

    private function unpair_short_code_and_post($short_code): bool {
        return $this->json_storage->delete_short_code_post_pair($short_code, $this->optionName);
    }

    public function get_short_code_post_pair($short_code): array | null {
        return $this->json_storage->get_short_code_pair($short_code, $this->optionName);
    }

    private function filter_already_paired_short_codes($short_codes): array {
        $paired_short_codes = array_column($this->json_storage->get_all_short_code_post_pairs($this->optionName), 'short_code');
    
        return array_filter($short_codes, function($short_code) use ($paired_short_codes) {
            return !in_array($short_code, $paired_short_codes);
        });
    }
    
    private function filter_already_paired_posts($posts): array {
        $pairs = $this->json_storage->get_all_short_code_post_pairs($this->optionName);

        // Extrahiere die gespeicherten post_ids (jetzt immer int)
        $paired_post_ids = array_map(function($pair) {
            return (int) $pair['post_id'];
        }, $pairs);

        // Filtere alle Posts, deren ID noch nicht gepairt ist
        return array_filter($posts, function($post) use ($paired_post_ids) {
            return !in_array((int) $post->ID, $paired_post_ids, true);
        });
    }
    
    public function render_short_code_post_pairer_component() {
        ob_start();
        if (isset($_GET['paired']) && $_GET['paired'] === 'success') {
            echo '<div class="notice notice-success"><p>Das Paar wurde erfolgreich erstellt.</p></div>';
        }
    
        $this->short_codes = $this->filter_already_paired_short_codes($this->short_codes);
        $this->posts = $this->filter_already_paired_posts($this->posts);
        
        echo '<style>
            .lvz-form-row {
                display: flex;
                align-items: center;
                margin-bottom: 16px;
                gap: 10px;
            }
            .lvz-form-label {
                min-width: 120px;
                font-weight: bold;
            }
            .lvz-wide-select {
                width: 250px;
                padding: 4px;
            }
        </style>';

        echo '<div>';
        echo '<h2>Shortcode und Beitrag Paare einteilen</h2>';
        echo '<form method="POST" action="">';
    
        // Shortcode-Dropdown
        echo '<div class="lvz-form-row">';
        echo '<label for="short_code" class="lvz-form-label">Shortcode:</label>';
        echo '<select name="short_code" id="short_code" class="lvz-wide-select">';
        foreach ($this->short_codes as $short_code) {
            echo '<option value="' . esc_attr($short_code) . '">' . esc_html($short_code) . '</option>';
        }
        echo '</select>';
        echo '</div>';

        // Beitrag-Dropdown
        echo '<div class="lvz-form-row">';
        echo '<label for="post" class="lvz-form-label">Beitrag:</label>';
        echo '<select name="post" id="post" class="lvz-wide-select">';

        foreach ($this->posts as $post) {
            echo '<option value="' . esc_attr($post->ID) . '">' . esc_html($post->post_title) . '</option>';
        }

        echo '</select>';
        echo '</div>';
        echo '<input type="submit" value="Paar erstellen" name="create_pair">';
        echo '</form>';
        echo '</div>';
        return ob_get_clean();
    }

    public function handle_all_pair_request() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert_all_shortcodes'])) {
            $all_pairs = $this->json_storage->get_all_short_code_post_pairs($this->optionName);

            $success = [];
            $already = [];
            $failed  = [];

            foreach ($all_pairs as $pair) {
                $post_id = $pair['post_id'];
                $short_code = $pair['short_code'];
                $post = get_post($post_id);

                if (!$post) {
                    $failed[] = $short_code . ' → ' . $post_id . ' (Beitrag nicht gefunden)';
                    continue;
                }

                if ($this->check_if_shortcode_is_inserted($pair)) {
                    $already[] = $short_code . ' → ' . $post->post_title;
                    continue;
                }

                // Versuch, den Shortcode einzufügen
                $original_content = $post->post_content;
                $post->post_content .= "\n[" . $short_code . "]";
                $result = wp_update_post($post);

                if ($result) {
                    $success[] = $short_code . ' → ' . $post->post_title;
                } else {
                    // Rückgängig machen, falls update fehlschlägt
                    $post->post_content = $original_content;
                    $failed[] = $short_code . ' → ' . $post->post_title;
                }
            }

            // Ausgabe der Ergebnisse
            if (!empty($success)) {
                echo '<div class="notice notice-success"><p>Erfolgreich eingefügt:<br>' . implode('<br>', array_map('esc_html', $success)) . '</p></div>';
            }
            if (!empty($already)) {
                echo '<div class="notice notice-warning"><p>Bereits vorhanden:<br>' . implode('<br>', array_map('esc_html', $already)) . '</p></div>';
            }
            if (!empty($failed)) {
                echo '<div class="notice notice-error"><p>Fehlgeschlagen:<br>' . implode('<br>', array_map('esc_html', $failed)) . '</p></div>';
            }
        }
    }
    
public function handle_pair_request() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_pair'])) {
        $short_code = sanitize_text_field($_POST['short_code']);
        $post_id    = intval($_POST['post']);
    
        if ($short_code && $post_id) {
            if ($this->pair_short_code_and_post($short_code, $post_id)) {
                $this->messages[] = [
                    'type' => 'success',
                    'content' => 'Das Paar wurde erfolgreich erstellt.'
                ];
            } else {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Fehler beim Erstellen des Paares.'
                ];
            }
        } else {
            $this->messages[] = [
                'type' => 'error',
                'content' => 'Ungültiger Shortcode oder Beitrag.'
            ];
        }
        return true;
    }
    return false;
}

    public function handle_post_request() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_post'])) {
            // Statt wp_redirect + exit
            // Speichere Ergebnis in einer Eigenschaft
            $this->messages[] = [
                'type' => 'success', // oder 'error'
                'content' => 'Beitrag wurde erfolgreich erstellt!'
            ];
            
            // Optional: Lade die Seite neu ohne den POST-Parameter
            // wp_redirect(remove_query_arg('create_post'));
            // exit;
        }
        
        // Rückgabewert, damit wir wissen, ob etwas passiert ist
        return !empty($this->messages);
    }

    public function handle_delete_request() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_pair'])) {
            $short_code = isset($_POST['short_code']) ? sanitize_text_field($_POST['short_code']) : '';
            
            if (empty($short_code)) {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'ShortCode muss angegeben werden.'
                ];
                return true;
            }
            
            if ($this->unpair_short_code_and_post($short_code)) {
                $this->messages[] = [
                    'type' => 'success',
                    'content' => 'Paar wurde erfolgreich gelöscht.'
                ];
            } else {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Fehler beim Löschen des Paares.'
                ];
            }
            
            return true;
        }
        return false;
    }

    public function render_short_code_post_pair() {
        ob_start();

        // Daten laden und anzeigen
        $short_code_posts_pairs = $this->json_storage->get_all_short_code_post_pairs($this->optionName);
    
        if (!empty($short_code_posts_pairs)) {
            echo '<div class="scrollable-list">';
            foreach ($short_code_posts_pairs as $pair) {
                if (!isset($pair['short_code']) || !isset($pair['post_id'])) {
                    continue;
                }
    
                $short_code = $pair['short_code'];
                $post = get_post($pair['post_id']);
    
                if (!$short_code || !$post) {
                    continue;
                }
    
                echo '<div class="pair-item">';
                echo '<form method="POST" action="">';
                echo '<div>';
                echo '<h3>Shortcode: ' . esc_html($short_code) . '</h3>';
                echo '<p>Beitrag: ' . esc_html($post->post_title) . '</p>';
                echo '</div>';
                echo '<input type="hidden" name="short_code" value="' . esc_attr($short_code) . '">';
                echo '<input type="hidden" name="post" value="' . esc_attr($post->ID) . '">';
                echo '<input type="submit" name="delete_pair" value="Paar löschen">';
                echo '</form>';
                echo '</div>';
            }
            echo '</div>';
    
            // CSS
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

        return ob_get_clean();
    }

    public function insert_short_code_into_post($short_code_post_pair) {
        $post_id = $short_code_post_pair['post_id'];
        $post = get_post($post_id);

        if($post) {
            if (strpos($post->postcontent, $short_code_post_pair['short_code']) === false) {
                $post->post_content .= "\n[" . $short_code_post_pair['short_code'] . "]";
                wp_update_post($post);
            } else {
                error_log('[Leistungsverzeichnis-Plugin] Shortcode bereits im Beitrag vorhanden: ' . $short_code_post_pair['short_code']);
            }
        }
    }

    private function check_if_shortcode_is_inserted($short_code_post_pair) {
        $post_id = $short_code_post_pair['post_id'];
        $post = get_post($post_id);

        if ($post) {
            return strpos($post->post_content, $short_code_post_pair['short_code']) !== false;
        }
        return false;
    }

    public function remove_shortcode_from_post($short_code_post_pair) {
        $post_id = $short_code_post_pair['post_id'];
        $post = get_post($post_id);

        if ($post) {
            $post->post_content = str_replace($short_code_post_pair['short_code'], '', $post->post_content);
            wp_update_post($post);
        }
    }

    // Render Funktionen für das Hinzufügen, Überprüfen und Löschen von Shortcodes in Posts
    // Später die Logik und das Rendern in eine separate Klasse auslagern
    public function render_shortcode_insertion() {
        ob_start();
        $short_code_posts_pairs = $this->json_storage->get_all_short_code_post_pairs($this->optionName);
        echo '<style>
            .lvz-button {
                margin-top: 10px;
            }
        </style>';
        if (!empty($short_code_posts_pairs)) {
            echo '<div class="scrollable-list">';
            foreach ($short_code_posts_pairs as $pair) {
                if (!isset($pair['short_code']) || !isset($pair['post_id'])) {
                    continue;
                }

                $short_code = $pair['short_code'];
                $post = get_post($pair['post_id']);

                if (!$short_code || !$post) {
                    continue;
                }

                echo '<div class="pair-item">';
                echo '<form method="POST" action="">';
                echo '<div>';
                echo '<h3>Shortcode: ' . esc_html($short_code) . '</h3>';
                echo '<p>Beitrag: ' . esc_html($post->post_title) . '</p>';
                echo '</div>';
                echo '<input type="hidden" name="short_code" value="' . esc_attr($short_code) . '">';
                echo '<input type="hidden" name="post" value="' . esc_attr($post->ID) . '">';
                echo '<input type="submit" name="insert_shortcode" value="Shortcode einfügen">';
                echo '</form>';
                echo '</div>';
            }
            echo '</div>';
            
            echo '<form method="POST" action="">';
            echo '<input type="submit" class="lvz-button" name="insert_all_shortcodes" value="Alle Shortcodes einfügen">';
            echo '</form>';
        } else {
            echo '<p>Keine Paare gefunden.</p>';
        }
        
        return ob_get_clean();
    }

    public function handle_insert_shortcode_request() {
        if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert_shortcode'])) {
            $short_code = sanitize_text_field($_POST['short_code']);
            $shortcode_post_pair = $this->json_storage->get_short_code_pair($short_code, $this->optionName);
            $post_id = intval($_POST['post']);
            $post = get_post($post_id);

            if ($short_code && $post) {
                if (!$this->check_if_shortcode_is_inserted($shortcode_post_pair)) {
                    $this->insert_short_code_into_post($shortcode_post_pair);
                    echo '<div class="notice notice-success"><p>Shortcode erfolgreich eingefügt.</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>Shortcode bereits im Beitrag vorhanden.</p></div>';
                }
            } else {
                echo '<div class="notice notice-error"><p>Ungültiger Shortcode oder Beitrag.</p></div>';
            }
        }
    }
}