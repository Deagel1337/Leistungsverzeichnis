<?php
namespace Yehor\Leistungsverzeichnis\shortcode;

class ShortCodeManager
{
    protected $shortcodes = [];
    private $saved_json = [];

    public function __construct(string $file_path = "") {
        if(empty($file_path)) {
            $upload_dir = wp_upload_dir();
            $file_path = trailingslashit($upload_dir['basedir']) . 'leistungsverzeichnis/leistungsverzeichnis.json';
        }

        $this->saved_json = $this->load_json_from_file($file_path);
    }

    public function create_short_codes_from_json($should_register = false): bool {
        foreach ($this->saved_json as $item) {
            $schnitstelle = $item['Schnittstelle'] ?? '';
            $modul = $item['Modul'] ?? '';
            $leistung = $item['Leistung'] ?? '';
            $aktionen = $item['Aktionen'] ?? '';
            $enthalten = !empty($item['Leistung enthalten']) && $item['Leistung enthalten'] ? 'Ja' : 'Nein';
    
            $id = sanitize_title($schnitstelle . '-' . $modul . '-' . $leistung);
    
            // Richtiger Zugriff auf Klassen-Property
            $this->shortcodes[$id] = [
                'schnitstelle' => $schnitstelle,
                'modul' => $modul,
                'leistung' => $leistung,
                'aktionen' => $aktionen,
                'enthalten' => $enthalten,
            ];
        }
    
        return count($this->shortcodes) > 0;
    }
    
    private function load_json_from_file(string $file_path): array {
        if (!file_exists($file_path)) {
            return []; // Datei existiert nicht, leeres Array zurückgeben
        }

        $content = file_get_contents($file_path); // Dateiinhalt lesen
        $data = json_decode($content, true); // JSON in ein Array dekodieren

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Fehler beim Dekodieren von JSON
            error_log('JSON-Fehler: ' . json_last_error_msg());
            return [];
        }

        return $data ?? []; // Daten zurückgeben oder leeres Array, falls null
    }

    public function get_prepared_short_codes(): array {
        return $this->shortcodes;
    }

    public function register_short_codes(bool $enable_logging = true): bool {
        if (count($this->shortcodes) === 0) {
            if ($enable_logging) {
                error_log('ShortCodeManager: Keine Shortcodes zum Registrieren gefunden.');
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
    
            if ($enable_logging) {
                error_log('ShortCodeManager: Shortcode "' . $id . '" registriert.');
            }
        }
    
        return true;
    }
    
    public function get_shortcode($short_code) {
        return $this->shortcodes[$short_code] ?? null;
    }

    //TODO: Namen anpassen
    public function delete_short_code($short_code, $delete_globally = false): bool {
        // Remove Shortcode locally
        if (isset($this->shortcodes[$short_code])) {
            unset($this->shortcodes[$short_code]);
            return true;
        }

        // Remove Shortcode globally
        if (shortcode_exists($short_code) && $delete_globally) {
            remove_shortcode($short_code);
            return true;
        }

        return false;
    }
}