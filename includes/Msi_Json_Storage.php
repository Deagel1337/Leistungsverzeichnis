<?php

class Msi_Json_Storage {

    protected $json;

    public function __construct($jsonData) {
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
}
