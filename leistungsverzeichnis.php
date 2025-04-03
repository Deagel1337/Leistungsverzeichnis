<?php
/**
 * Plugin Name: Modul Shortcode Importer
 * Description: Erstellt Beiträge mit Shortcodes aus einer JSON API.
 * Version: 1.2.1
 * Author: Yehor Strakhov
 */

// Sicherheits-Check
if (!defined('ABSPATH')) {
    exit;
}

// Konstante für Plugin-Pfad
define('MSI_PLUGIN_DIR', plugin_dir_path(__FILE__));

 function msi_load_files(array $paths) {
    foreach ($paths as $file) {
        require_once MSI_PLUGIN_DIR . $file;
    }
}

msi_load_files([
    'includes/Msi_Json_Storage.php',
    'includes/shortcode/ModulLeistungShortcode.php',
    'includes/api/RestRoutes.php',
    'includes/admin/SettingsInit.php',
    'includes/admin/SettingsPage.php',
    'includes/admin/LeistungsverzeichnisHistory.php',
]);