<?php
// Sicherheitscheck (sollte immer ganz oben stehen)
if (!defined('ABSPATH')) {
    exit;
}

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
            echo 'Schnittstelle: <strong>' . esc_html($item['Schnittstelle'] ?? '-') . '</strong> – ';
            echo 'Modul: <strong>' . esc_html($item['Modul'] ?? '-') . '</strong>';
            echo '<p>Leistung: ' . esc_html($item['Leistung'] ?? '') . '</p>';
            echo '<p>Aktionen: ' . esc_html($item['Aktionen'] ?? '') . '</p>';
            echo '<p>Leistung enthalten: ' . esc_html(!empty($item['Leistung enthalten']) ? 'Ja' : 'Nein') . '</p>';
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

        <?php msi_render_json_history_box(); ?>
    </div>
    <?php
}
