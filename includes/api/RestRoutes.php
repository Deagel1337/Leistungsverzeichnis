<?php
namespace Yehor\Leistungsverzeichnis\api;
use Yehor\Leistungsverzeichnis\shortcode\ShortCodeManager;
use Yehor\Leistungsverzeichnis\Msi_Json_Storage;
use WP_REST_Request;
use WP_REST_Response;
use WP_Query;

// Sicherheitscheck
if (!defined('ABSPATH')) {
    exit;
}

// API-Route wird registriert
add_action('rest_api_init', function () {
    register_rest_route('modul-importer/v1', '/create-posts', [
        'methods'  => 'POST',
        'callback' => __NAMESPACE__ . '\\msi_handle_json',
        'permission_callback' => '__return_true',
    ]);
});


// Funktion Handler für JSON-Daten des Leistungsverzeichnisses
/**
 * @param WP_REST_Request $request
 * @return WP_REST_Response
 */
// function msi_handle_json(WP_REST_Request $request) {
//     try {
//         $items = $request->get_json_params();

//         if (empty($items)) {
//             return new WP_REST_Response(['message' => 'Keine Daten erhalten.'], 400);
//         }

//         foreach ($items as $item) {
//             $schnittstelle = sanitize_text_field($item['Schnittstelle'] ?? '');
//             $modul         = sanitize_text_field($item['Modul'] ?? '');
//             $leistung      = sanitize_text_field($item['Leistung'] ?? '');
//             $aktionen      = sanitize_text_field($item['Aktionen'] ?? '');
//             $enthalten     = !empty($item['Leistung enthalten']) && $item['Leistung enthalten'] ? 'Ja' : 'Nein';

//             $post_title = $schnittstelle . ' – ' . $modul;

//             $shortcode = sprintf(
//                 '[modul_leistung leistung="%s" aktionen="%s" enthalten="%s"]',
//                 esc_attr($leistung),
//                 esc_attr($aktionen),
//                 esc_attr($enthalten)
//             );

//             $query = new WP_Query([
//                 'post_type'      => 'post',
//                 'title'          => $post_title,
//                 'posts_per_page' => 1,
//                 'fields'         => 'ids'
//             ]);

//             if (empty($query->posts)) {
//                 wp_insert_post([
//                     'post_title'   => $post_title,
//                     'post_content' => $shortcode,
//                     'post_status'  => 'publish',
//                     'post_type'    => 'post'
//                 ]);
//             }
//         }

//         return new WP_REST_Response(['message' => 'Beiträge wurden erstellt.'], 200);

//     } catch (\Exception $e) {
//         // Fehlerbehandlung: Rückgabe eines 202-Statuscodes mit der Fehlermeldung
//         return new WP_REST_Response([
//             'message' => 'Ein Fehler ist aufgetreten.',
//             'error'   => $e->getMessage()
//         ], 202);
//     }
// }
function msi_handle_json(WP_REST_Request $request) {
    $items = $request->get_json_params();

    if (empty($items)) {
        return new WP_REST_Response(['message' => 'Keine Daten erhalten.'], 400);
    }

    $storage = new Msi_Json_Storage($items);
    $storage->saveAsOption(); // speichert unter 'leistungsverzeichnis_json'
    $storage->save_as_file();
    

    // foreach ($items as $item) {
    //     $schnittstelle = sanitize_text_field($item['Schnittstelle'] ?? '');
    //     $modul         = sanitize_text_field($item['Modul'] ?? '');
    //     $leistung      = sanitize_text_field($item['Leistung'] ?? '');
    //     $aktionen      = sanitize_text_field($item['Aktionen'] ?? '');
    //     $enthalten     = !empty($item['Leistung enthalten']) && $item['Leistung enthalten'] ? 'Ja' : 'Nein';

    //     $post_title = $schnittstelle . ' – ' . $modul;

    //     $shortcode = sprintf(
    //         '[modul_leistung leistung="%s" aktionen="%s" enthalten="%s"]',
    //         esc_attr($leistung),
    //         esc_attr($aktionen),
    //         esc_attr($enthalten)
    //     );

    //     $query = new WP_Query([
    //         'post_type'      => 'post',
    //         'title'          => $post_title,
    //         'posts_per_page' => 1,
    //         'fields'         => 'ids'
    //     ]);

    //     if (empty($query->posts)) {
    //         wp_insert_post([
    //             'post_title'   => $post_title,
    //             'post_content' => $shortcode,
    //             'post_status'  => 'publish',
    //             'post_type'    => 'post'
    //         ]);
    //     }
    // }

    return new WP_REST_Response(['message' => 'Beiträge wurden erstellt.'], 200);
}
