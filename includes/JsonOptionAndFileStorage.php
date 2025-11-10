<?php

namespace Yehor\Leistungsverzeichnis;

class JsonOptionAndFileStorage {

    protected $json;

    public function __construct($jsonData = []) {
        if (is_array($jsonData)) {
            $this->json = $jsonData;
        } elseif (is_string($jsonData)) {
            $this->json = json_decode($jsonData, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \InvalidArgumentException('Ungültiges JSON übergeben');
            }
        } else {
            throw new \InvalidArgumentException('JSON muss ein Array oder String sein');
        }
    }

    /**
     * @return array JSON-Daten als Array
     */
    public function asArray(): array {
        return $this->json;
    }

    /**
     * @return string JSON-String
     */
    public function asJsonString(): string {
        return wp_json_encode($this->json, JSON_PRETTY_PRINT);
    }

    /**
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert
     * @return bool true bei Erfolg, false bei Fehlern
     */
    public function saveAsOption(string $optionName = 'leistungsverzeichnis_json'): bool {
        return update_option($optionName, $this->json);
    }

    /**
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert
     * @return bool true bei Erfolg, false bei Fehlern
     */
    public function appendToOption(string $optionName = 'leistungsverzeichnis_json'): bool {
        $existing = get_option($optionName, []);
        $existing[] = $this->json;
        return update_option($optionName, $existing);
    }

    /**
     * Gibt den aktuellen JSON-Inhalt zurück.
     *
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert
     * @return array Der aktuelle JSON-Inhalt als Array
     */
    public static function getCurrentJson(string $optionName = 'leistungsverzeichnis_json'): array {
        return get_option($optionName, []);
    }

    /**
     * Speichert ein Shortcode-Post-Paar in der Option.
     *
     * @param array $shortcode_post_pair Das Shortcode-Post-Paar, das gespeichert werden soll
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert
     * @return bool true bei Erfolg, false bei Fehlern
     */
    public function saveShortcodePostPair($shortcode_post_pair, $optionName = 'leistungsverzeichnis_json'): bool {
        $existing = get_option($optionName, []);
        $existing[] = $shortcode_post_pair;
        return update_option($optionName, $existing);
    }

    /**
     * Gibt ein Shortcode-Post-Paar zurück, wenn es existiert.
     *
     * @param string $shortcode Der Shortcode, dessen Paar abgerufen werden soll.
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert
     * @return array|null Das Shortcode-Post-Paar oder null, wenn nicht gefunden
     */
    public function getShortcodePair($shortcode, $optionName = 'leistungsverzeichnis_json'): array | null {
        $existing = get_option($optionName, []);
        foreach ($existing as $pair) {
            if ($pair['shortcode'] === $shortcode) {
                return $pair;
            }
        }
        return null;
    }

    /**
     * Löscht ein Shortcode-Post-Paar aus der Option.
     *
     * @param string $shortcode Der Shortcode, dessen Paar gelöscht werden soll.
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert, Standardnamen für die Option ist 'leistungsverzeichnis_json'
     * @return bool true bei Erfolg, false bei Fehlern
     */
    public function deleteShortcodePostPair($shortcode, $optionName = 'leistungsverzeichnis_json'): bool {
        error_log("=== DELETE PAIR DEBUG ===");
        error_log("Shortcode: " . $shortcode);
        error_log("Option Name: " . $optionName);
        
        $existing = get_option($optionName, []);
        error_log("Existing pairs count: " . count($existing));
        error_log("Existing pairs: " . print_r($existing, true));
        
        // Suche das Paar
        $pairKey = null;
        $pair = null;
        
        foreach ($existing as $key => $currentPair) {
            if ($currentPair['shortcode'] === $shortcode) {
                $pairKey = $key;
                $pair = $currentPair;
                break;
            }
        }
        
        // Paar nicht gefunden
        if ($pairKey === null) {
            error_log("Shortcode '{$shortcode}' existiert nicht.");
            return false;
        }
        
        // Lösche Shortcode aus dem Beitrag
        error_log("Lösche Shortcode-Post-Paar: {$pair['shortcode']}");
        
        if (!$this->deleteShortcodeFromPost($pair)) {
            error_log("Fehler beim Löschen des Shortcodes aus dem Beitrag: {$pair['shortcode']}");
        } else {
            error_log('✅ Shortcode erfolgreich aus Post entfernt.');
        }
        
        // Entferne Paar aus dem Array
        unset($existing[$pairKey]);
        
        // Aktualisiere Option
        if (!update_option($optionName, array_values($existing))) {
            error_log("Fehler beim Aktualisieren der Option nach Löschung: {$pair['shortcode']}");
            return false;
        }
        
        return true;
    }

    private function deleteShortcodeFromPost($shortcodePostPair): bool
    {
        if (empty($shortcodePostPair['post_id']) || empty($shortcodePostPair['shortcode'])) {
            return false;
        }

        $postId    = (int) $shortcodePostPair['post_id'];
        $shortcode = (string) $shortcodePostPair['shortcode'];

        $post = get_post($postId);
        if ( ! $post || 'revision' === $post->post_type) {
            return false;
        }

        // Shortcode-Tag sauber extrahieren (falls jemand "[mein_shortcode]" übergibt)
        $tag = trim($shortcode);
        $tag = trim($tag, "[]/ \t\n\r\0\x0B");
        // sehr konservative Validierung des Tag-Namens
        if ($tag === '' || !preg_match('/^[A-Za-z0-9_:-]+$/', $tag)) {
            return false;
        }

        $original = (string) $post->post_content;
        $content  = $original;

        // 1) Klassische Shortcodes entfernen (umschließend und selbstschließend)
        if (function_exists('get_shortcode_regex')) {
            $pattern = get_shortcode_regex([$tag]);
            // Entfernt ALLE Vorkommen
            $content = preg_replace('/' . $pattern . '/s', '', $content);
        } else {
            // Fallback für extrem alte WP-Versionen
            $tagQuoted = preg_quote($tag, '/');
            // umschließend: [tag ...]...[/tag]
            $content = preg_replace('/\['.$tagQuoted.'(?:\s+[^\]]*)?\](.*?)\[\/'.$tagQuoted.'\]/si', '', $content);
            // selbstschließend: [tag ...] oder [tag ... /]
            $content = preg_replace('/\['.$tagQuoted.'(?:\s+[^\]]*)?\/?\]/si', '', $content);
        }

        // 2) Ganzen Gutenberg-Shortcode-Block entfernen, wenn er genau diesen Shortcode enthält
        //    <!-- wp:shortcode --> [mein_shortcode ...] <!-- /wp:shortcode -->
        $tagQuotedForBlock = preg_quote($tag, '/');
        $content = preg_replace(
            '/<!--\s*wp:shortcode\s*-->.*?\['.$tagQuotedForBlock.'(?:\s+[^\]]*)?\/?\].*?<!--\s*\/wp:shortcode\s*-->[\r\n]*/si',
            '',
            $content
        );

        // 3) Aufräumen: übermäßige Leerzeilen reduzieren
        $content = preg_replace("/\n{3,}/", "\n\n", $content);

        if ($content === $original) {
            return false;
        }

        $result = wp_update_post(
            [
                'ID'           => $postId,
                'post_content' => $content,
            ],
            true // WP_Error bei Fehlern
        );

        if (is_wp_error($result)) {
            error_log('Shortcode entfernen fehlgeschlagen: ' . $result->get_error_message());
            return false;
        }

        return true;
    }
    
    /**
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert. Standardnamen für die Option ist 'leistungsverzeichnis_json'
     * @return array Array mit allen Shortcode-Post-Paaren
     */
    public function getAllShortCodePostPairs($optionName = 'leistungsverzeichnis_json'): array {
        return get_option($optionName, []);
    }

    /**
     * @param string $filename Dateiname der JSON-Datei. Standardwert für diesen Parameter ist 'leistungsverzechnis.json'
     * @return bool|string Pfad zur Datei bei Erfolg, false bei Fehlern
     */
    public function saveAsFile(string $filename = 'leistungsverzeichnis.json'): bool | string {
        $uploadDir = wp_upload_dir();
        $baseDir = trailingslashit($uploadDir['basedir']) . 'leistungsverzeichnis/';

        if(!file_exists($baseDir)) {
            wp_mkdir_p($baseDir);
        }

        $filePath = $baseDir . sanitize_file_name($filename);

        $result = file_put_contents($filePath, $this->asJsonString());

        if ($result === false) {
            return false;
        }

        return $filePath;
    }

    /**
     * @param string $filename Dateiname der JSON-Datei. Standardwert für diesen Parameter ist 'leistungsverzechnis.json'
     * @return bool true bei Erfolg, false bei Fehlern
     */
    public function updateSavedFile(string $filename = 'leistungsverzeichnis.json'): bool {
        $uploadDir = wp_upload_dir();
        $baseDir = trailingslashit($uploadDir['basedir']) . 'leistungsverzeichnis/';

        if(!file_exists($baseDir)) {
            wp_mkdir_p($baseDir);
        }

        $filePath = $baseDir . sanitize_file_name($filename);

        if (!file_exists($filePath)) {
            return false;
        }

        $result = file_put_contents($filePath, $this->asJsonString());

        return $result !== false;
    }
    
    /**
     * Setze das Array im Objekt. Leere Arrays werden abgelehnt
     * @param array $json JSON-Daten als Array
     * @return bool true bei Erfolg, false bei Fehlern
     * 
     */
    public function setJson(array $json): bool {
        if(empty($json)) {
            return false;
        }

        $this->json = $json;
        return true;
    }

    /**
    * @param string $filePath Pfad zur JSON-Datei
    * @return array Array mit den geladenen JSON-Daten oder leeres Array bei Fehlern 
    */
    public function loadFromFile(string $filePath): array {
        if(!file_exists($filePath) || !is_readable($filePath)) {
            return [];
        }

        $jsonData = file_get_contents($filePath);
        $jsonParsed = json_decode($jsonData, true);

        if(json_last_error() !== JSON_ERROR_NONE) {
            return [];
        }

        return $jsonParsed;
    }

    /**
     * @param string $filePath Pfad zur JSON-Datei
     * @return bool Gib true oder false zurück, bedeutet er überprüft, ob die Datei im Upload-Verzeichnis
     * vorhanden ist
     */
    public function doesJsonFileExists(string $filePath = 'leistungsverzeichnis.json'): bool {
        $uploadDir = wp_upload_dir();
        $baseDir = trailingslashit($uploadDir['basedir']) . 'leistungsverzeichnis/';
        $filePath = $baseDir . sanitize_file_name($filePath);

        return file_exists($filePath);
    }

    /**
     * Vergleicht den gespeicherten JSON-Inhalt mit neuen Daten und gibt nur die Änderungen zurück.
     *
     * @param array $newData Neues JSON-Array
     * @return array Array mit 'added', 'removed' und 'changed' Einträgen
     */
    public function compareWith(array $newData): array {
        $oldData = $this->json;

        // Hilfsfunktionen: Indexiere nach "Nr" oder beliebigem Key, hier nehme ich "Nr"
        $indexBy = function(array $list, string $key = 'Nr'): array {
            $indexed = [];
            foreach ($list as $item) {
                if (isset($item[$key])) {
                    $indexed[$item[$key]] = $item;
                }
            }
            return $indexed;
        };

        $oldIndexed = $indexBy($oldData);
        $newIndexed = $indexBy($newData);

        $added = array_diff_key($newIndexed, $oldIndexed);
        $removed = array_diff_key($oldIndexed, $newIndexed);

        $changed = [];

        foreach (array_intersect_key($oldIndexed, $newIndexed) as $key => $oldItem) {
            if ($oldItem != $newIndexed[$key]) {
                $changed[$key] = [
                    'old' => $oldItem,
                    'new' => $newIndexed[$key],
                ];
            }
        }

        return [
            'added' => $added,
            'removed' => $removed,
            'changed' => $changed,
        ];
    }
}
