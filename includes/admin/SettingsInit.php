<?php
function wporg_settings_init() {
    register_setting('wporg', 'wporg_options');

    // Beispiel-Section mit Dropdown
    add_settings_section(
        'wporg_section_developers',
        __('The Matrix has you.', 'wporg'),
        'wporg_section_developers_callback',
        'wporg'
    );

    add_settings_field(
        'wporg_field_pill',
        __('Pill', 'wporg'),
        'wporg_field_cb',
        'wporg',
        'wporg_section_developers',
        [
            'label_for'         => 'wporg_field_pill',
            'class'             => 'wporg_row',
            'wporg_custom_data' => 'custom',
        ]
    );

    // Leistungsverzeichnis-Historie anzeigen
    add_settings_section(
        'wporg_leistungsverzeichnis',
        __('Leistungsverzeichnis - History', 'wporg'),
        'wporg_section_leistungsverzeichnis_callback',
        'wporg'
    );

    // add_settings_field(
    //     'wporg_leistungsverzeichnis_field',
    //     __('History', 'wporg'),
    //     'wporg_field_leistungsverzeichnis_cb',
    //     'wporg',
    //     'wporg_leistungsverzeichnis',
    //     [
    //         'label_for'         => 'wporg_leistungsverzeichnis_field',
    //         'class'             => 'wporg_row',
    //         'wporg_custom_data' => 'custom',
    //     ]
    // );
}

add_action('admin_init', 'wporg_settings_init');
