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

require_once MSI_PLUGIN_DIR . 'includes/components/ShortCodePostLogic.php';
require_once MSI_PLUGIN_DIR . 'includes/components/ShortCodePostHandler.php';
require_once MSI_PLUGIN_DIR . 'includes/components/ShortCodePostRenderer.php';
require_once MSI_PLUGIN_DIR . 'includes/components/ShortCodePostsPairer.php';

require_once MSI_PLUGIN_DIR . 'includes/admin/ShortcodePairerAdminView.php';
require_once MSI_PLUGIN_DIR . 'includes/admin/SettingsPage.php';
require_once MSI_PLUGIN_DIR . 'includes/shortcode/ModulLeistungShortcode.php';
require_once MSI_PLUGIN_DIR . 'includes/api/RestRoutes.php';

// Die Shortcodes müssen registriert werden, bevor sie verwendet werden können
// WordPress registriert Shortcodes jedes mal, wenn die Seite geladen wird
// und sie werden in der Reihenfolge registriert, in der sie gefunden werden

add_action('init', function() {
    $upload_dir = wp_upload_dir();
    $file_path = trailingslashit($upload_dir['basedir']) . 'leistungsverzeichnis/leistungsverzeichnis.json';

    if (file_exists($file_path)) {
        $shortcode_manager = new \Yehor\Leistungsverzeichnis\shortcode\ShortCodeManager($file_path);
        
        if ($shortcode_manager->create_short_codes_from_json()) {
            $shortcode_manager->register_short_codes();
        }
    }
});
