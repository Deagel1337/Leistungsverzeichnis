<?php
/**
 * Plugin Name: Modul Shortcode Importer
 * Description: Erstellt Beiträge mit Shortcodes aus einer JSON API.
 * Version: 1.2.3
 * Author: Yehor Strakhov
 */

// Sicherheits-Check
if (!defined('ABSPATH')) {
    exit;
}

// Konstante für Plugin-Pfad
define('MSI_PLUGIN_DIR', plugin_dir_path(__FILE__));

require_once __DIR__ . '/vendor/autoload.php';

require_once MSI_PLUGIN_DIR . 'includes/components/ShortcodePostLogic.php';
require_once MSI_PLUGIN_DIR . 'includes/components/ShortcodePostHandler.php';
require_once MSI_PLUGIN_DIR . 'includes/components/ShortcodePostRenderer.php';
require_once MSI_PLUGIN_DIR . 'includes/components/ShortcodePostsPairer.php';

require_once MSI_PLUGIN_DIR . 'includes/admin/ShortcodePairerAdminView.php';
require_once MSI_PLUGIN_DIR . 'includes/admin/SettingsPage.php';
require_once MSI_PLUGIN_DIR . 'includes/shortcode/ModulLeistungShortcode.php';
require_once MSI_PLUGIN_DIR . 'includes/api/RestRoutes.php';

// Die Shortcodes müssen registriert werden, bevor sie verwendet werden können
// WordPress registriert Shortcodes jedes mal, wenn die Seite geladen wird
// und sie werden in der Reihenfolge registriert, in der sie gefunden werden

add_action('init', function() {
    $uploadDir = wp_upload_dir();
    $file_path = trailingslashit($uploadDir['basedir']) . 'leistungsverzeichnis/leistungsverzeichnis.json';

    if (file_exists($file_path)) {
        $shortcode_manager = new \Yehor\Leistungsverzeichnis\shortcode\ShortcodeManager($file_path);
        
        if ($shortcode_manager->createShortcodesFromJson()) {
            $shortcode_manager->registerShortcodes();
        }
    }
});

add_action('before_delete_post', function ($postId) {
    $jsonStorage = new \Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage([]);
    $logic = new \Yehor\Leistungsverzeichnis\components\ShortcodePostLogic($jsonStorage, 'shortcode_pairs');
    
    // Finde das Paar anhand der Post-ID und lösche es
    $result = $logic->deleteShortcodePostPairByPostId($postId);
    
    if ($result) {
        error_log("Shortcode-Post-Paar für Post-ID {$postId} wurde automatisch gelöscht.");
    }
});