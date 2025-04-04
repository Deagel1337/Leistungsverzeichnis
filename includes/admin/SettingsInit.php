<?php
namespace Yehor\Leistungsverzeichnis\admin;

function wporg_settings_init() {
    add_settings_section(
        'wporg_leistungsverzeichnis',
        __('Leistungsverzeichnis - History', 'wporg'),
        'wporg_section_leistungsverzeichnis_callback',
        'wporg'
    );
}

add_action('admin_init', 'wporg_settings_init');
