<?php

namespace Yehor\Leistungsverzeichnis\components;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;
use Yehor\Leistungsverzeichnis\shortcode\ShortCodeManager;

class ShortCodePostLogic {
    private $json_storage;
    private $optionName;

    public function __construct(JsonOptionAndFileStorage $json_storage, $optionName) {
        $this->json_storage = $json_storage;
        $this->optionName = $optionName;
    }

    public function pairShortCodeAndPost($short_code, $post_id): bool {
        if ($short_code && $post_id) {
            $short_code_post_pair = [
                'short_code' => $short_code,
                'post_id' => $post_id,
            ];
            $this->json_storage->save_short_code_and_post_pair($short_code_post_pair, $this->optionName);
            return true;
        }
        return false;
    }

    public function unpairShortCodeAndPost($short_code): bool {
        return $this->json_storage->delete_short_code_post_pair($short_code, $this->optionName);
    }

    public function getShortCodePostPair($short_code): array | null {
        return $this->json_storage->get_short_code_pair($short_code, $this->optionName);
    }

    public function getAllPairs(): array {
        return $this->json_storage->get_all_short_code_post_pairs($this->optionName);
    }

    public function filterAlreadyPairedShortCodes($short_codes): array {
        $paired_short_codes = array_column($this->getAllPairs(), 'short_code');
        return array_filter($short_codes, function($short_code) use ($paired_short_codes) {
            return !in_array($short_code, $paired_short_codes);
        });
    }

    public function filterAlreadyPairedPosts($posts): array {
        $pairs = $this->getAllPairs();
        $paired_post_ids = array_map(function($pair) {
            return (int) $pair['post_id'];
        }, $pairs);

        return array_filter($posts, function($post) use ($paired_post_ids) {
            return !in_array((int) $post->ID, $paired_post_ids, true);
        });
    }

    public function insertShortCodeIntoPost($short_code_post_pair): bool {
        $post_id = $short_code_post_pair['post_id'];
        $post = get_post($post_id);

        if($post) {
            if (!$this->checkIfShortcodeIsInserted($short_code_post_pair)) {
                $post->post_content .= "\n[" . $short_code_post_pair['short_code'] . "]";
                return (bool) wp_update_post($post);
            }
        }
        return false;
    }

    public function checkIfShortcodeIsInserted($short_code_post_pair): bool {
        $post_id = $short_code_post_pair['post_id'];
        $post = get_post($post_id);

        if ($post) {
            return strpos($post->post_content, $short_code_post_pair['short_code']) !== false;
        }
        return false;
    }

    public function removeShortcodeFromPost($short_code_post_pair): bool {
        $post_id = $short_code_post_pair['post_id'];
        $post = get_post($post_id);

        if ($post) {
            $post->post_content = str_replace($short_code_post_pair['short_code'], '', $post->post_content);
            return (bool) wp_update_post($post);
        }
        return false;
    }

    public function insertAllShortcodes(): array {
        $all_pairs = $this->getAllPairs();
        $success = [];
        $already = [];
        $failed = [];

        foreach ($all_pairs as $pair) {
            $post_id = $pair['post_id'];
            $short_code = $pair['short_code'];
            $post = get_post($post_id);

            if (!$post) {
                $failed[] = $short_code . ' → ' . $post_id . ' (Beitrag nicht gefunden)';
                continue;
            }

            if ($this->checkIfShortcodeIsInserted($pair)) {
                $already[] = $short_code . ' → ' . $post->post_title;
                continue;
            }

            if ($this->insertShortCodeIntoPost($pair)) {
                $success[] = $short_code . ' → ' . $post->post_title;
            } else {
                $failed[] = $short_code . ' → ' . $post->post_title;
            }
        }

        return [
            'success' => $success,
            'already' => $already,
            'failed' => $failed
        ];
    }

    public function createPostsForShortcodes(array $shortcodes): bool {
        foreach($shortcodes as $shortcode) {
            $result = wp_insert_post([
                'post_title' => $shortcode['title'],
                'post_content' => $shortcode['content'],
                'post_status' => 'publish',
                'post_type' => 'post',
            ]);

            if(is_wp_error($result)) {
                error_log('Fehler beim Erstellen des Beitrags für Shortcode: ' . $shortcode['title']);
                return false;
            }
        }
        return true;
    }

    public function createPostForShortcode($shortcode): bool {
        $shortcode_manager = new ShortCodeManager();
        $register_result = $shortcode_manager->create_short_codes_from_json();

        if(!$register_result) {
            error_log('Fehler beim Registrieren des Shortcodes: ' . $shortcode);
            return false;
        }

        $retrived_shortcode = $shortcode_manager->get_shortcode($shortcode);

        error_log('Retrived Shortcode: ' . print_r($retrived_shortcode, true));

        // Einfügen des Shortcodes
        $shortcode_content = function($shortcode_data) {
            ob_start();
            echo '<div class="modul-box">
                    <h3>' . esc_html($shortcode_data['leistung']) . '</h3>
                    <p><strong>Aktionen:</strong> ' . esc_html($shortcode_data['aktionen']) . '</p>
                    <p><strong>Leistung enthalten:</strong> ' . ($shortcode_data['enthalten'] ? 'Ja' : 'Nein') . '</p>
                    <p><strong>Schnittstelle:</strong> ' . esc_html($shortcode_data['schnitstelle']) . '</p>
                    <p><strong>Modul:</strong> ' . esc_html($shortcode_data['modul']) . '</p>
                </div>';
            return ob_get_clean();
        };

        if (!$retrived_shortcode) {
            error_log('Shortcode nicht gefunden: ' . $shortcode);
            return false;
        }

        $result = wp_insert_post([
            'post_title' => $retrived_shortcode['leistung'],
            'post_content' => $shortcode_content($retrived_shortcode),
            'post_status' => 'publish',
            'post_type' => 'post',
            'meta_input' => [
                'shortcode_name' => $shortcode,
                'schnittstelle' => $retrived_shortcode['schnitstelle'],
                'modul' => $retrived_shortcode['modul'],
            ]
        ]);

        if(is_wp_error($result) || $result === 0) {
            error_log('Fehler beim Erstellen des Beitrags für Shortcode: ' . $retrived_shortcode['leistung']);
            return false;
        }

        error_log('Beitrag erfolgreich erstellt für Shortcode: ' . $retrived_shortcode['leistung'] . ' (ID: ' . $result . ')');
        return true;
    }


    /**
     * Filtert nur die eigenen registrierten Shortcodes aus den globalen WordPress Shortcodes.
     *
     * @param array $shortcodes Alle verfügbaren Shortcodes (optional)
     * @return array Gefilterte Liste nur der eigenen Shortcodes
     */
    public function filterCustomRegisteredShortcodes(array $shortcodes = []): array {
        global $shortcode_tags;
        
        if (empty($shortcode_tags)) {
            return [];
        }
        
        // Hole alle registrierten WordPress Shortcodes
        $all_registered_shortcodes = array_keys($shortcode_tags);
        
        // Filtere nur deine eigenen Shortcodes (mit ShortCodeManager erstellt)
        $shortcode_manager = new ShortCodeManager();
        $shortcode_manager->create_short_codes_from_json();
        $your_shortcodes = array_keys($shortcode_manager->get_prepared_short_codes());
        
        // Rückgabe: Nur die Shortcodes, die sowohl registriert als auch deine eigenen sind
        return array_intersect($all_registered_shortcodes, $your_shortcodes);
    }
}