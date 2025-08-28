<?php
namespace Yehor\Leistungsverzeichnis\services;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;
use Yehor\Leistungsverzeichnis\shortcode\ShortCodeManager;

class LeistungsverzeichnisService {

    private JsonOptionAndFileStorage $storage;

    public function __construct(array $items = []) {
        if(empty($items)) {
            error_log('LeistungsverzeichnisService: Keine Daten übergeben.');
            $this->storage = new JsonOptionAndFileStorage([]);
        }
        else {
            $this->storage = new JsonOptionAndFileStorage($items);
        }
    }

    public function save_json_and_file(string $optionName = '') {
        if(strlen($optionName) > 0) {
            $this->storage->saveAsOption($optionName);
        } else {
            $this->storage->saveAsOption();
        }

        $this->storage->save_as_file();
    }

    public function register_shortcodes(): bool {
        // Die ShortCodes zum Leistungsverzeichnis werden von der JSON-Datei geladen
        // Damit die neuen ShortCodes registriert werden, muss die JSON-Datei aktualisiert werden
        // und die ShortCodes müssen erneut registriert werden

        if(!$this->storage->does_json_file_exists()) {
            $this->storage->save_as_file();
        }

        $result_update = $this->storage->update_saved_file();

        if($result_update) {
            $upload_dir = wp_upload_dir();
            $file_path = trailingslashit($upload_dir['basedir']) . 'leistungsverzeichnis/leistungsverzeichnis.json';
            $shortcode_manager = new ShortCodeManager($file_path);
            $shortcode_manager->create_short_codes_from_json();
            $result_shortcode_register = $shortcode_manager->register_short_codes();

            if($result_shortcode_register) {
                // Überprüfen, ob es neue ShortCodes gibt
                // Wenn ja, dann ShortCode registrieren und eine Nachricht zurücksenden, dass neue ShortCodes vorhanden sind und eingerichtet werden sollen
                // Im Admin-Menü soll es die Möglichkeit geben zu Entscheiden, ob bei neuen ShortCodes, die noch keinen Beitrag haben, 
                // automatisch neue Beiträge erstellt und gepaired werden oder mann es manuell macht.
                // Mal darüber nachdenken.
                // Fürs erste reicht es, wenn die ShortCodes registriert werden
            }
            else {
                error_log('ShortCodeManager: Fehler beim Registrieren der Shortcodes.');
                return false;
            }
        }

        return true;
    }

    public function create_posts_for_shortcodes(array $shortcodes): bool {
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
}