<?php

namespace Yehor\Leistungsverzeichnis\components;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;
use Yehor\Leistungsverzeichnis\shortcode\ShortcodeManager;

class ShortcodePostLogic {
    private $jsonStorage;
    private $optionName;
    
    public function __construct(JsonOptionAndFileStorage $jsonStorage, $optionName) {
        $this->jsonStorage = $jsonStorage;
        $this->optionName = $optionName;
    }

    public function pairShortCodeAndPost($shortcode, $postId): bool {
        if ($shortcode && $postId) {
            $shortcodePostPair = [
                'shortcode' => $shortcode,
                'post_id' => $postId,
            ];
            $this->jsonStorage->saveShortcodePostPair($shortcodePostPair, $this->optionName);
            return true;
        }
        return false;
    }

    public function unpairShortCodeAndPost($shortcode): bool {
        return $this->jsonStorage->deleteShortcodePostPair($shortcode, $this->optionName);
    }

    public function getShortCodePostPair($shortcode): array | null {
        return $this->jsonStorage->getShortcodePair($shortcode, $this->optionName);
    }

    public function getAllPairs(): array {
        return $this->jsonStorage->getAllShortCodePostPairs($this->optionName);
    }

    public function filterAlreadyPairedShortCodes($shortcodes): array {
        $pairedShortCodes = array_column($this->getAllPairs(), 'shortcode');
        return array_filter($shortcodes, function($shortcode) use ($pairedShortCodes) {
            return !in_array($shortcode, $pairedShortCodes);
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

    public function insertShortCodeIntoPost($shortcodePostPair): bool {
        $postId = $shortcodePostPair['post_id'];
        $post = get_post($postId);

        if($post) {
            if (!$this->checkIfShortcodeIsInserted($shortcodePostPair)) {
                $post->post_content .= "\n[" . $shortcodePostPair['shortcode'] . "]";
                return (bool) wp_update_post($post);
            }
        }
        return false;
    }

    public function checkIfShortcodeIsInserted($shortcodePostPair): bool {
        $postId = $shortcodePostPair['post_id'];
        $post = get_post($postId);

        if ($post) {
            return strpos($post->post_content, $shortcodePostPair['shortcode']) !== false;
        }
        return false;
    }

    public function removeShortcodeFromPost($shortcodePostPair): bool {
        $postId = $shortcodePostPair['post_id'];
        $post = get_post($postId);

        if ($post) {
            $post->post_content = str_replace($shortcodePostPair['shortcode'], '', $post->post_content);
            return (bool) wp_update_post($post);
        }
        return false;
    }

    public function insertAllShortcodes(): array {
        $allPairs = $this->getAllPairs();
        $success = [];
        $already = [];
        $failed = [];

        foreach ($allPairs as $pair) {
            $postId = $pair['post_id'];
            $shortcode = $pair['shortcode'];
            $post = get_post($postId);

            if (!$post) {
                $failed[] = $shortcode . ' → ' . $postId . ' (Beitrag nicht gefunden)';
                continue;
            }

            if ($this->checkIfShortcodeIsInserted($pair)) {
                $already[] = $shortcode . ' → ' . $post->post_title;
                continue;
            }

            if ($this->insertShortCodeIntoPost($pair)) {
                $success[] = $shortcode . ' → ' . $post->post_title;
            } else {
                $failed[] = $shortcode . ' → ' . $post->post_title;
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
        $shortcodeManager = new ShortcodeManager();
        $registerResult = $shortcodeManager->createShortcodesFromJson();

        if(!$registerResult) {
            error_log('Fehler beim Registrieren des Shortcodes: ' . $shortcode);
            return false;
        }

        $retrivedShortcode = $shortcodeManager->getShortcode($shortcode);

        error_log('Retrived Shortcode: ' . print_r($retrivedShortcode, true));

        // Einfügen des Shortcodes
        $shortcodeContent = function($shortcodeData) {
            ob_start();
            echo '<div class="modul-box">
                    <h3>' . esc_html($shortcodeData['leistung']) . '</h3>
                    <p><strong>Aktionen:</strong> ' . esc_html($shortcodeData['aktionen']) . '</p>
                    <p><strong>Leistung enthalten:</strong> ' . ($shortcodeData['enthalten'] ? 'Ja' : 'Nein') . '</p>
                    <p><strong>Schnittstelle:</strong> ' . esc_html($shortcodeData['schnittstelle']) . '</p>
                    <p><strong>Modul:</strong> ' . esc_html($shortcodeData['modul']) . '</p>
                </div>';
            return ob_get_clean();
        };

        if (!$retrivedShortcode) {
            error_log('Shortcode nicht gefunden: ' . $shortcode);
            return false;
        }

        $standardCategoryName = 'leistungen';
        $standardCategory = $this->getCategory($standardCategoryName);

        $result = wp_insert_post([
            'post_title' => $retrivedShortcode['leistung'],
            'post_content' => $shortcodeContent($retrivedShortcode),
            'post_status' => 'draft',
            'post_type' => 'post',
            'post_category' => [$standardCategory],
            'meta_input' => [
                'shortcode_name' => $shortcode,
                'schnittstelle' => $retrivedShortcode['schnittstelle'],
                'modul' => $retrivedShortcode['modul'],
            ]
        ]);

        if(is_wp_error($result) || $result === 0) {
            error_log('Fehler beim Erstellen des Beitrags für Shortcode: ' . $retrivedShortcode['leistung']);
            return false;
        }

        $pairCreated = $this->pairShortCodeAndPost($shortcode, $result);

        if(!$pairCreated) {
            error_log('Warnung: Beitrag erstellt, aber Paar konnte nicht gespeichert werden.');
        }
        
        error_log('Beitrag erfolgreich erstellt für Shortcode: ' . $retrivedShortcode['leistung'] . ' (ID: ' . $result . ')');
        return $result;
    }

    private function getCategory(string $categoryName): int {
        $category = get_term_by('name', $categoryName, 'category');

        if ($category && !is_wp_error($category)) {
            return $category->term_id;
        }

        error_log('Kategorie "' . $categoryName . '" nicht gefunden. Verwende Standard-Kategorie.');
        return 1;
    }

    /**
     * Filtert nur die eigenen registrierten Shortcodes aus den globalen WordPress Shortcodes.
     * @param array $shortcodes Alle verfügbaren Shortcodes (optional)
     * @return array Gefilterte Liste nur der eigenen Shortcodes
     */
    public static function filterCustomRegisteredShortcodes(): array {
        global $shortcode_tags;
    
        if (empty($shortcode_tags)) {
            return [];
        }
        
        // Hole alle registrierten WordPress Shortcodes
        $allRegisteredShortcodes = array_keys($shortcode_tags);
        
        // Filtere nur deine eigenen Shortcodes (mit ShortcodeManager erstellt)
        $shortcodeManager = new ShortcodeManager();
        $shortcodeManager->createShortcodesFromJson();
        $yourShortcodes = array_keys($shortcodeManager->getPreparedShortcodes());
        
        // Shortcodes, die sowohl registriert als auch deine eigenen sind
        $customShortcodes = array_intersect($allRegisteredShortcodes, $yourShortcodes);
        
        // Hole bereits gepaarte Shortcodes
        $jsonStorage = new JsonOptionAndFileStorage();
        $logic = new self($jsonStorage, 'shortcode_pairs');
        $pairedShortcodes = array_column($logic->getAllPairs(), 'shortcode');
        
        // Entferne gepaarte Shortcodes aus der Liste
        $filteredShortcodes = array_filter($customShortcodes, function($shortcode) use ($pairedShortcodes) {
            return !in_array($shortcode, $pairedShortcodes);
        });
        
        return array_values($filteredShortcodes);
    }

    /**
     * Löscht ein Shortcode-Post-Paar anhand der Post-ID
     * 
     * @param int $postId Die ID des gelöschten Posts
     * @param string $optionName Name der Option mit den Paaren
     * @return bool true bei Erfolg, false wenn Paar nicht gefunden
     */
    public function deleteShortcodePostPairByPostId(int $postId, string $optionName = 'shortcode_pairs'): bool {
        $existing = get_option($optionName, []);
        $found = false;
        
        foreach ($existing as $key => $pair) {
            if (isset($pair['post_id']) && (int)$pair['post_id'] === $postId) {
                error_log("Lösche Shortcode-Post-Paar für Post-ID {$postId}: {$pair['shortcode']}");
                
                // Entferne aus Array
                unset($existing[$key]);
                $found = true;
                break; // Ein Post kann nur in einem Paar sein
            }
        }
        
        if (!$found) {
            return false; // Kein Paar für diese Post-ID gefunden
        }
        
        // Aktualisiere Option (Array neu indizieren)
        if (!update_option($optionName, array_values($existing))) {
            error_log("Fehler beim Aktualisieren der Option nach Löschung von Post-ID {$postId}");
            return false;
        }
        
        return true;
    }
}