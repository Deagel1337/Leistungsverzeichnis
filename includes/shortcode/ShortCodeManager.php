<?php
namespace Yehor\Leistungsverzeichnis\shortcode;

class ShortcodeManager
{
    protected $shortcodes = [];
    private $saved_json = [];

    public function __construct(string $filePath = "") {
        if(empty($filePath)) {
            $upload_dir = wp_upload_dir();
            $filePath = trailingslashit($upload_dir['basedir']) . 'leistungsverzeichnis/leistungsverzeichnis.json';
        }

        $this->saved_json = $this->loadJsonFromFile($filePath);
    }

    public function createShortcodesFromJson($should_register = false): bool {
        foreach ($this->saved_json as $item) {
            $schnittstelle = $item['Schnittstelle'] ?? '';
            $modul = $item['Modul'] ?? '';
            $leistung = $item['Leistung'] ?? '';
            $aktionen = $item['Aktionen'] ?? '';
            $enthalten = !empty($item['Leistung enthalten']) && $item['Leistung enthalten'] ? 'Ja' : 'Nein';
    
            $id = sanitize_title($schnittstelle . '-' . $modul . '-' . $leistung);
    
            // Richtiger Zugriff auf Klassen-Property
            $this->shortcodes[$id] = [
                'schnittstelle' => $schnittstelle,
                'modul' => $modul,
                'leistung' => $leistung,
                'aktionen' => $aktionen,
                'enthalten' => $enthalten,
            ];
        }
    
        return count($this->shortcodes) > 0;
    }
    
    private function loadJsonFromFile(string $filePath): array {
        if (!file_exists($filePath)) {
            return []; // Datei existiert nicht, leeres Array zurückgeben
        }

        $content = file_get_contents($filePath); // Dateiinhalt lesen
        $data = json_decode($content, true); // JSON in ein Array dekodieren

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Fehler beim Dekodieren von JSON
            error_log('JSON-Fehler: ' . json_last_error_msg());
            return [];
        }

        return $data ?? []; // Daten zurückgeben oder leeres Array, falls null
    }

    public function getPreparedShortcodes(): array {
        return $this->shortcodes;
    }

    public function registerShortcodes(bool $enableLogging = true): bool {
        if (count($this->shortcodes) === 0) {
            if ($enableLogging) {
                error_log('ShortcodeManager: Keine Shortcodes zum Registrieren gefunden.');
            }
            return false;
        }
    
        foreach ($this->shortcodes as $id => $shortcode) {
            add_shortcode($id, function () use ($shortcode) {
                ob_start();
                ?>
                <div class="modul-box">
                    <h3><?php echo esc_html($shortcode['leistung']); ?></h3>
                    <p><strong>Aktionen:</strong> <?php echo esc_html($shortcode['aktionen']); ?></p>
                    <p><strong>Leistung enthalten:</strong> <?php echo esc_html($shortcode['enthalten']); ?></p>
                </div>
                <?php
                return ob_get_clean();
            });
    
            if ($enableLogging) {
                error_log('ShortcodeManager: Shortcode "' . $id . '" registriert.');
            }
        }
    
        return true;
    }
    
    public function getShortcode($shortcode) {
        return $this->shortcodes[$shortcode] ?? null;
    }

    public function deleteShortcode($shortcode, $delete_globally = false): bool {
        // Remove Shortcode locally
        if (isset($this->shortcodes[$shortcode])) {
            unset($this->shortcodes[$shortcode]);
            return true;
        }

        // Remove Shortcode globally
        if (shortcode_exists($shortcode) && $delete_globally) {
            remove_shortcode($shortcode);
            return true;
        }

        return false;
    }
}