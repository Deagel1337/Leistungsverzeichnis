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

    public function asArray(): array {
        return $this->json;
    }

    public function asJsonString(): string {
        return wp_json_encode($this->json, JSON_PRETTY_PRINT);
    }

    public function saveAsOption(string $optionName = 'leistungsverzeichnis_json'): bool {
        return update_option($optionName, $this->json);
    }

    public function appendToOption(string $optionName = 'leistungsverzeichnis_json'): bool {
        $existing = get_option($optionName, []);
        $existing[] = $this->json;
        return update_option($optionName, $existing);
    }

    public function save_short_code_and_post_pair($short_code_post_pair): bool {
        $optionName = 'leistungsverzeichnis_json';
        $existing = get_option($optionName, []);
        $existing[] = $short_code_post_pair;
        return update_option($optionName, $existing);
    }

    public function get_short_code_pair($short_code) {
        $optionName = 'leistungsverzeichnis_json';
        $existing = get_option($optionName, []);
        foreach ($existing as $pair) {
            if ($pair['short_code'] === $short_code) {
                return $pair;
            }
        }
        return null;
    }

    public function delete_short_code_post_pair($short_code): bool {
        $optionName = 'leistungsverzeichnis_json';
        $existing = get_option($optionName, []);
        foreach ($existing as $key => $pair) {
            if ($pair['short_code'] === $short_code) {
                unset($existing[$key]);
                return update_option($optionName, array_values($existing));
            }
        }
        return false;
    }

    public function get_all_short_code_post_pairs(): array {
        $optionName = 'leistungsverzeichnis_json';
        return get_option($optionName, []);
    }
}
