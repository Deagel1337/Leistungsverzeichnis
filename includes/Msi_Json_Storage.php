<?php

namespace Yehor\Leistungsverzeichnis;

class Msi_Json_Storage {

    protected $json;

    public function __construct($jsonData = []) {
        if (is_array($jsonData)) {
            $this->json = $jsonData;
        } elseif (is_string($jsonData)) {
            $this->json = json_decode($jsonData, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new InvalidArgumentException('Ungültiges JSON übergeben');
            }
        } else {
            throw new InvalidArgumentException('JSON muss ein Array oder String sein');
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
    public static function get_current_json(string $optionName = 'leistungsverzeichnis_json'): array {
        return get_option($optionName, []);
    }

    /**
     * Speichert ein Shortcode-Post-Paar in der Option.
     *
     * @param array $short_code_post_pair Das Shortcode-Post-Paar, das gespeichert werden soll
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert
     * @return bool true bei Erfolg, false bei Fehlern
     */
    public function save_short_code_and_post_pair($short_code_post_pair, $optionName = 'leistungsverzeichnis_json'): bool {
        $existing = get_option($optionName, []);
        $existing[] = $short_code_post_pair;
        return update_option($optionName, $existing);
    }

    /**
     * Gibt ein Shortcode-Post-Paar zurück, wenn es existiert.
     *
     * @param string $short_code Der Shortcode, dessen Paar abgerufen werden soll.
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert
     * @return array|null Das Shortcode-Post-Paar oder null, wenn nicht gefunden
     */
    public function get_short_code_pair($short_code, $optionName = 'leistungsverzeichnis_json'): array | null {
        $existing = get_option($optionName, []);
        foreach ($existing as $pair) {
            if ($pair['short_code'] === $short_code) {
                return $pair;
            }
        }
        return null;
    }

    /**
     * Löscht ein Shortcode-Post-Paar aus der Option.
     *
     * @param string $short_code Der Shortcode, dessen Paar gelöscht werden soll.
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert
     * @return bool true bei Erfolg, false bei Fehlern
     */
    public function delete_short_code_post_pair($short_code, $optionName = 'leistungsverzeichnis_json'): bool {
        $existing = get_option($optionName, []);
    
        foreach ($existing as $key => $pair) {
            if ($pair['short_code'] === $short_code) {
                error_log("Lösche Shortcode-Post-Paar: " . $pair['short_code']);
                unset($existing[$key]);
                $updated_result = update_option($optionName, $existing);
    
                if (!$updated_result) {
                    error_log("Fehler beim Löschen des Shortcode-Post-Paares: " . $pair['short_code']);
                    return false;
                }
    
                return true;
            }
        }
    
        error_log("Shortcode " . $short_code . " existiert nicht.");
    
        return false;
    }

    /**
     * @param string $optionName Name der Option, die den JSON-Inhalt speichert
     * @return array Array mit allen Shortcode-Post-Paaren
     */
    public function get_all_short_code_post_pairs($optionName = 'leistungsverzeichnis_json'): array {
        return get_option($optionName, []);
    }

    /**
     * @param string $filename Dateiname der JSON-Datei
     * @return bool|string Pfad zur Datei bei Erfolg, false bei Fehlern
     */
    public function save_as_file(string $filename = 'leistungsverzeichnis.json'): bool | string {
        $upload_dir = wp_upload_dir();
        $base_dir = trailingslashit($upload_dir['basedir']) . 'leistungsverzeichnis/';

        if(!file_exists($base_dir)) {
            wp_mkdir_p($base_dir);
        }

        $file_path = $base_dir . sanitize_file_name($filename);

        $result = file_put_contents($file_path, $this->asJsonString());

        if ($result === false) {
            return false;
        }

        return $file_path;
    }

    /**
     * @param string $filename Dateiname der JSON-Datei
     * @return bool true bei Erfolg, false bei Fehlern
     */
    public function update_saved_file(string $filename = 'leistungsverzeichnis.json'): bool {
        $upload_dir = wp_upload_dir();
        $base_dir = trailingslashit($upload_dir['basedir']) . 'leistungsverzeichnis/';

        if(!file_exists($base_dir)) {
            wp_mkdir_p($base_dir);
        }

        $file_path = $base_dir . sanitize_file_name($filename);

        if (!file_exists($file_path)) {
            return false;
        }

        $result = file_put_contents($file_path, $this->asJsonString());

        if ($result === false) {
            return false;
        }

        return true;
    }
    
    /**
     * @param array $json JSON-Daten als Array
     * @return bool true bei Erfolg, false bei Fehlern
     */
    public function set_json(array $json): bool {
        $this->json = $json;
        return true;
    }

    /**
    * @param string $file_path Pfad zur JSON-Datei
    * @return array Array mit den geladenen JSON-Daten oder leeres Array bei Fehlern 
    */
    public function load_from_file(string $file_path): array {
        if(!file_exists($file_path) || !is_readable($file_path)) {
            return [];
        }

        $json_data = file_get_contents($file_path);
        $json_parsed = json_decode($json_data, true);

        if(json_last_error() !== JSON_ERROR_NONE) {
            return [];
        }

        return $json_parsed;
    }

    public function does_json_file_exists(string $file_path = 'leistungsverzeichnis.json'): bool {
        $upload_dir = wp_upload_dir();
        $base_dir = trailingslashit($upload_dir['basedir']) . 'leistungsverzeichnis/';
        $file_path = $base_dir . sanitize_file_name($file_path);

        return file_exists($file_path);
    }

    /**
     * Vergleicht den gespeicherten JSON-Inhalt mit neuen Daten und gibt nur die Änderungen zurück.
     *
     * @param array $new_data Neues JSON-Array
     * @return array Array mit 'added', 'removed' und 'changed' Einträgen
     */
    public function compare_with(array $new_data): array {
        $old_data = $this->json;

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

        $old_indexed = $indexBy($old_data);
        $new_indexed = $indexBy($new_data);

        $added = array_diff_key($new_indexed, $old_indexed);
        $removed = array_diff_key($old_indexed, $new_indexed);

        $changed = [];

        foreach (array_intersect_key($old_indexed, $new_indexed) as $key => $old_item) {
            if ($old_item != $new_indexed[$key]) {
                $changed[$key] = [
                    'old' => $old_item,
                    'new' => $new_indexed[$key],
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
