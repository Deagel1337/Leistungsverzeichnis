<?php
namespace Yehor\Leistungsverzeichnis\admin;

// Sicherheitscheck (sollte immer ganz oben stehen)
if (!defined('ABSPATH')) {
    exit;
}

// Sektionen

function wporg_section_leistungsverzeichnis_callback($args) {
    ?>
    <p id="<?php echo esc_attr($args['id']); ?>">
        <?php esc_html_e('Leistungsverzeichnis Versionen', 'wporg'); ?>
    </p>
    <?php
}

// Feld-Callbacks
// Die Vorschau zu den Shortcodes wird hier angezeigt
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

// Admin-Menü registrieren
add_action('admin_menu', function () {
    add_menu_page(
        'WPOrg',
        'Leistungsverzeichnis',
        'manage_options',
        'wporg',
        __NAMESPACE__ . '\\wporg_options_page_html' // Namespace hinzufügen
    );
});

// Optionsseite-HTML
// Hier wird die ganze Seite gerendert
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
        <!-- <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
        <?php msi_render_json_history_box(); ?>
        <h1>Kategorien vom Leistungsverzeichnis</h1>
        <?php render_leistungsverzeichnis_categories(); ?>
        <h1>Beiträge durch Kategorien gefiltert</h1>
        <?php render_group_of_posts_by_categories(); ?> -->
        <h1>Pairing</h1>
        <?php
            if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
                echo '<div class="notice notice-success"><p>Paar wurde erfolgreich gelöscht.</p></div>';
            }

            render_short_code_pairer_compoenet();
        ?>
        <!-- <h1>Regisitrierte Short Codes</h1>
        <?php render_registered_short_codes(); ?> -->
    </div>
    <?php
}

function render_registered_short_codes() {
    $short_codes = array_keys($GLOBALS['shortcode_tags']);

    echo '<div class="shortcode-list">';
    echo '<h2>Registrierte Shortcodes</h2>';
    echo '<ul style="list-style: none; padding-left: 0;">';
    foreach ($short_codes as $short_code) {
        echo '<li>' . esc_html($short_code) . '</li>';
    }
    echo '</ul>';
    echo '</div>';
}

function render_leistungsverzeichnis_categories() {
    $categories = get_leistungsverzeichnis_categories_v2();

    if (!empty($categories)) {
        echo '<div class="leistungsverzeichnis-categories">';
        echo '<ul style="list-style: none; padding-left: 0;">';

        foreach ($categories as $category_name) {
            echo '<li>' . esc_html($category_name) . '</li>';
        }

        echo '</ul>';
        echo '</div>';
    } else {
        echo '<p class="description">Keine Kategorien gefunden.</p>';
    }
}

// Get all categories for the Leistungsverzeichnis
function get_leistungsverzeichnis_categories(): array {
    $args = array(
        'taxonomy'   => 'category',
        'hide_empty' => false,
    );

    $categories = get_categories($args);

    $category_names = [];

    foreach ( $categories as $category ) {
        array_push($category_names, $category->name);
    }

    return $category_names;
}

function get_leistungsverzeichnis_categories_v2(): array {
    $args = array(
        'taxonomy'     => 'category',
        'hide_empty'   => false,
        'orderby'      => 'name',
        'parent'       => 0, // nur Oberkategorien zuerst holen
    );

    $top_categories = get_categories($args);
    $category_names = [];

    foreach ( $top_categories as $top_cat ) {
        // Oberkategorie hinzufügen
        $category_names[] = $top_cat->name;

        // Unterkategorien holen
        $child_args = array(
            'taxonomy'   => 'category',
            'hide_empty' => false,
            'parent'     => $top_cat->term_id,
        );

        $child_categories = get_categories($child_args);

        foreach ( $child_categories as $child_cat ) {
            $category_names[] = '– ' . $child_cat->name;
        }
    }

    return $category_names;
}

function get_leistungen_subcategories(): array {
    // Hole die Kategorie "Leistungen" anhand ihres Namens
    $leistungen_category = get_category_by_slug('leistungen');

    if (!$leistungen_category) {
        return []; // Falls die Kategorie nicht existiert, gib ein leeres Array zurück
    }

    // Hole die Unterkategorien der Kategorie "Leistungen"
    $args = [
        'taxonomy'   => 'category',
        'hide_empty' => false,
        'parent'     => $leistungen_category->term_id, // Setze die parent-ID auf die ID von "Leistungen"
    ];

    $subcategories = get_categories($args);

    // Extrahiere die Namen der Unterkategorien
    $subcategory_names = [];
    foreach ($subcategories as $subcategory) {
        $subcategory_names[] = $subcategory->name;
    }

    return $subcategory_names;
}

function get_all_leistungen_posts(): array {
    $args = [
        'post_type'      => 'post',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ];

    $query = new WP_QUERY($args);
}