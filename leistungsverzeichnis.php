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

require_once __DIR__ . '/vendor/autoload.php';

require_once MSI_PLUGIN_DIR . 'includes/admin/LeistungsverzeichnisHistory.php';
require_once MSI_PLUGIN_DIR . 'includes/admin/SettingsPage.php';
require_once MSI_PLUGIN_DIR . 'includes/shortcode/ModulLeistungShortcode.php';