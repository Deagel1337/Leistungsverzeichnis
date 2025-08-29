<?php
namespace Yehor\Leistungsverzeichnis\services;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;
use Yehor\Leistungsverzeichnis\shortcode\ShortcodeManager;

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

    /**
     * Speichert den Inhalt von einem JSON-Objekt in einer lokalen Datei fürs Plugin
     * 
     * @param string $optionName Name der Option in Wordpress, wo der JSON-Inhalt abgespeichert werden soll
     * @return bool Gibt zurück, ob das Speichern des JSON-Inhalts erfolgreich war
     */
    public function saveJsonToFile(string $optionName = ''): bool {
        $result = false;

        if (strlen($optionName) > 0) {
            $result = $this->storage->saveAsOption($optionName);
        } else {
            $result = $this->storage->saveAsOption();
        }

        error_log('saveAsOption result: ' . var_export($result, true));

        if (!$result) {
            error_log("Could not save to WordPress options!");
            return false;
        }

        $resultSaveToFile = $this->storage->saveAsFile();
        
        error_log('saveAsFile result: ' . var_export($resultSaveToFile, true));

        if (!$resultSaveToFile) {
            error_log("Could not save to file!");
            return false;
        }

        return $resultSaveToFile;
    }

    /**
     *  Die ShortCodes zum Leistungsverzeichnis werden von der JSON-Datei geladen
     *  Damit die neuen ShortCodes registriert werden, muss die JSON-Datei aktualisiert werden
     *  und die ShortCodes müssen erneut registriert werden
     * 
     * @return bool Gibt zurück, ob das Updaten der JSON Datei erfolgreich war
     */
    public function registerShortcodes(): bool {
        if(!$this->storage->doesJsonFileExists()) {
            if(!$this->storage->saveAsFile()) {
                error_log('LeistungsverzeichnisService: Konnte JSON-Datei nicht erstellen.');
                return false;
            }
        }

        $resultUpdate = $this->storage->updateSavedFile();

        if($resultUpdate) {
            $uploadDir = wp_upload_dir();
            $filePath = trailingslashit($uploadDir['basedir']) . 'leistungsverzeichnis/leistungsverzeichnis.json';
            
            if(!file_exists($filePath)) {
                error_log('LeistungsverzeichnisService: JSON-Datei nicht gefunden: ' . $filePath);
                return false;
            }
            
            $shortcodeManager = new ShortcodeManager($filePath);
            $shortcodeManager->createShortcodesFromJson();
            $resultShortcodeRegister = $shortcodeManager->registerShortcodes();


            if(!$resultShortcodeRegister) {
                error_log('ShortcodeManager: Fehler beim Registrieren der Shortcodes.');
                return false;
            }
            return true;
        }
        else {
            error_log('LeistungsverzeichnisService: Fehler beim Registrieren der Shortcodes.');
            return false;
        }
    }

    public function createPostsForShortcodes(array $shortcodes): bool {
        error_log("createPostsForShortcodes wurde nicht implementiert");
        return false;
    }
}