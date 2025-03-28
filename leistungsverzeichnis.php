<?php
/**
 * Plugin Name: Modul Shortcode Importer
 * Description: Erstellt Beiträge mit Shortcodes aus einer JSON API.
 * Version: 1.1.1
 * Author: Yehor Strakhov
 */

// Sicherheits-Check
if (!defined('ABSPATH')) {
    exit;
}

// Konstante für Plugin-Pfad
define('MSI_PLUGIN_DIR', plugin_dir_path(__FILE__));

// Dateien werden hier eingebunden
require_once MSI_PLUGIN_DIR . 'includes/Msi_Json_Storage.php';

/**
 * Plugin Code für das Generieren von Beiträgen
 * Folgende Funktionalitäten müssen noch implementiert werden:
 * - Die generierten Beiträge müssen die richtigen Kategorien zugeteilt bekommen
 * - Vielleicht noch Tests
 * - Skripte für das Erstellen der ZIP-Datei
 */

// REST-API-Route registrieren
add_action('rest_api_init', function () {
    register_rest_route('modul-importer/v1', '/create-posts', [
        'methods'  => 'POST',
        'callback' => 'msi_handle_json',
        'permission_callback' => '__return_true'
    ]);
});

function msi_handle_json(WP_REST_Request $request) {
    $items = $request->get_json_params();

    if (empty($items)) {
        return new WP_REST_Response(['message' => 'Keine Daten erhalten.'], 400);
    }

    $storage = new Msi_Json_Storage($items);
    $storage->saveAsOption(); // speichert unter 'leistungsverzeichnis_json'

    foreach ($items as $item) {
        $schnittstelle = sanitize_text_field($item['Schnittstelle'] ?? '');
        $modul         = sanitize_text_field($item['Modul'] ?? '');
        $leistung      = sanitize_text_field($item['Leistung'] ?? '');
        $aktionen      = sanitize_text_field($item['Aktionen'] ?? '');
        $enthalten     = !empty($item['Leistung enthalten']) && $item['Leistung enthalten'] ? 'Ja' : 'Nein';

        $post_title = $schnittstelle . ' – ' . $modul;

        $shortcode = sprintf(
            '[modul_leistung leistung="%s" aktionen="%s" enthalten="%s"]',
            esc_attr($leistung),
            esc_attr($aktionen),
            esc_attr($enthalten)
        );

        $query = new WP_Query([
            'post_type'      => 'post',
            'title'          => $post_title,
            'posts_per_page' => 1,
            'fields'         => 'ids'
        ]);

        if (empty($query->posts)) {
            wp_insert_post([
                'post_title'   => $post_title,
                'post_content' => $shortcode,
                'post_status'  => 'publish',
                'post_type'    => 'post'
            ]);
        }
    }

    return new WP_REST_Response(['message' => 'Beiträge wurden erstellt.'], 200);
}

// Shortcode registrieren
add_shortcode('modul_leistung', function ($atts) {
    $atts = shortcode_atts([
        'leistung'  => '',
        'aktionen'  => '',
        'enthalten' => ''
    ], $atts);

    ob_start(); ?>
    <div class="modul-box">
        <h3><?php echo esc_html($atts['leistung']); ?></h3>
        <p><strong>Aktionen:</strong> <?php echo esc_html($atts['aktionen']); ?></p>
        <p><strong>Leistung enthalten:</strong> <?php echo esc_html($atts['enthalten']); ?></p>
    </div>
    <?php return ob_get_clean();
});

/**
 * Plugin Code für das Erstellen von eigenen Einstellungen
 */

// Einstellungen registrieren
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

// Sektionen
function wporg_section_developers_callback($args) {
    ?>
    <p id="<?php echo esc_attr($args['id']); ?>">
        <?php esc_html_e('Follow the white rabbit.', 'wporg'); ?>
    </p>
    <?php
}

function wporg_section_leistungsverzeichnis_callback($args) {
    ?>
    <p id="<?php echo esc_attr($args['id']); ?>">
        <?php esc_html_e('Leistungsverzeichnis Versionen', 'wporg'); ?>
    </p>
    <?php
}

// Feld-Callbacks
function wporg_field_cb($args) {
    $options = get_option('wporg_options', []);
    ?>
    <select
        id="<?php echo esc_attr($args['label_for']); ?>"
        data-custom="<?php echo esc_attr($args['wporg_custom_data']); ?>"
        name="wporg_options[<?php echo esc_attr($args['label_for']); ?>]">
        <option value="red" <?php selected($options[$args['label_for']] ?? '', 'red'); ?>>
            <?php esc_html_e('red pill', 'wporg'); ?>
        </option>
        <option value="blue" <?php selected($options[$args['label_for']] ?? '', 'blue'); ?>>
            <?php esc_html_e('blue pill', 'wporg'); ?>
        </option>
    </select>
    <p class="description">
        <?php esc_html_e('You take the blue pill and the story ends...', 'wporg'); ?>
    </p>
    <p class="description">
        <?php esc_html_e('You take the red pill and you stay in Wonderland...', 'wporg'); ?>
    </p>
    <?php
}

function wporg_field_leistungsverzeichnis_cb($args) {
    $items = get_option('leistungsverzeichnis_json', []);

    if (!empty($items)) {
        echo '<ul style="list-style-type: none; padding: 0;">';
        foreach ($items as $item) {
            echo '<li style="border: 1px solid #ccc; padding: 10px; margin-bottom: 10px;">';
            echo 'Schnitstelle: <strong>' . esc_html($item['Schnittstelle'] ?? '-') . '</strong> – ';
            echo 'Modul: <strong>' . esc_html($item['Modul'] ?? '-') . '</strong>';
            echo '<p> Leistung: ' . esc_html($item['Leistung'] ?? '') . '</p>';
            echo '<p> Aktionen: ' . esc_html($item['Aktionen'] ?? '') . '</p>';
            echo '<p> Leistung enthalten ' . esc_html(!empty($item['Leistung enthalten']) ? 'Ja' : 'Nein') . '</p>';
            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p class="description">Es sind keine Einträge vorhanden.</p>';
        echo '<p class="description">Bitte die JSON API aufrufen.</p>';
    }
}

// Admin-Menü
function wporg_options_page() {
    add_menu_page(
        'WPOrg',
        'WPOrg Options',
        'manage_options',
        'wporg',
        'wporg_options_page_html'
    );
}
add_action('admin_menu', 'wporg_options_page');

// Optionsseite-HTML
function wporg_options_page_html() {
    if (!current_user_can('manage_options')) {
        return;
    }

    if (isset($_GET['settings-updated'])) {
        add_settings_error('wporg_messages', 'wporg_message', __('Settings Saved', 'wporg'), 'updated');
    }

    settings_errors('wporg_messages');
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
        <form action="options.php" method="post">
            <?php
            settings_fields('wporg');
            do_settings_sections('wporg');
            submit_button(__('Save Settings', 'wporg'));
            ?>
        </form>

        <?php
        msi_render_json_history_box();
        ?>
    </div>
    <?php
}


function msi_render_json_history_box() {
    $items = get_option('leistungsverzeichnis_json', []);

    echo '<div class="wrap">';
    echo '<h2>Importiertes Leistungsverzeichnis</h2>';

    if (!empty($items)) {
        echo '<ul style="list-style-type: none; padding: 0;">';
        foreach ($items as $item) {
            $leistung = $item['Leistung'] ?? '-';
            $aktionen = $item['Aktionen'] ?? '-';
            $enthalten = !empty($item['Leistung enthalten']) ? 'Ja' : 'Nein';

            $shortcode = sprintf(
                '[modul_leistung leistung="%s" aktionen="%s" enthalten="%s"]',
                esc_attr($leistung),
                esc_attr($aktionen),
                esc_attr($enthalten)
            );

            $rendered = do_shortcode($shortcode);

            echo '<li style="border: 1px solid #ccc; padding: 10px; margin-bottom: 10px;">';
            echo 'Schnittstelle: <strong>' . esc_html($item['Schnittstelle'] ?? '-') . '</strong> – ';
            echo 'Modul: <strong>' . esc_html($item['Modul'] ?? '-') . '</strong>';
            echo '<p>Leistung: ' . esc_html($item['Leistung'] ?? '') . '</p>';
            echo '<p>Aktionen: ' . esc_html($item['Aktionen'] ?? '') . '</p>';
            echo '<p>Leistung enthalten: ' . esc_html(!empty($item['Leistung enthalten']) ? 'Ja' : 'Nein') . '</p>';
            echo '<br>';
            echo '<p><code>' . esc_html($shortcode) . '</code></p>';
            echo '<div style="background: #f9f9f9; padding: 10px; margin-bottom: 10px;">' . $rendered . '</div>';
            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p>Keine Einträge vorhanden.</p>';
        echo '<p>Bitte die JSON API aufrufen.</p>';
    }

    echo '</div>';
}