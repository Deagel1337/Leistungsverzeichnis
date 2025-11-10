<?php
namespace Yehor\Leistungsverzeichnis\api;

use Yehor\Leistungsverzeichnis\services\LeistungsverzeichnisService;
use WP_REST_Request;
use WP_REST_Response;

if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function () { 
    register_rest_route('module-importer/v1', '/short-codes', [
        'methods' => 'POST',
        'callback' => __NAMESPACE__ . '\\lzvHandleShortcodeCallback',
        'permission_callback' => function () {
            // Der Dev Modus wurde durch die wp-config.php aktiviert. Mehr dazu in der README.md
            if(lzvIsDevMode()) {
                return true;
            }

            // Für die Produktion. Wichtig ist, dass das der Dev-Modus ausgeschaltet ist, wenn man das Plugin in der Produktion benutzen will.
            return is_user_logged_in() && current_user_can('edit_posts');
        },
    ]);
});

function lzvHandleShortcodeCallback(WP_REST_Request $request) {
    try {
        $items = $request->get_json_params();
    
        if (empty($items)) {
            return new WP_REST_Response(['message' => 'Keine Daten erhalten.'], 400);
        }
    
        $service = new LeistungsverzeichnisService($items);
        $result = $service->registerShortcodes();
    
        if($result == false) {
            return new WP_REST_Response(['message' => 'Fehler beim Registrieren der Shortcodes.'], 500);
        }
    
        return new WP_REST_Response(['message' => 'Shortcodes wurden erstellt.'], 200);
    } catch (\Exception $e) {
        error_log("Erstellen und Regisitrieren der Shortcodes ist fehlgeschlagen!");
        
        if(lzvIsDevMode()) {
            return new WP_REST_Response(['message' => 'Shortcodes wurden nicht erstellt',
                                         'error' => $e->getMessage(),
                                         'trace' => $e->getTraceAsString()
                                        ], 500);
        }
        
        return new WP_REST_Response(['message' => 'Shortcodes wurden nicht erstellt!'], 500);
    }
}

function lzvIsDevMode() {
    if(defined('LZV_DEV_MODE') && LZV_DEV_MODE === true){
        error_log('⚠️ WARNUNG: Leistungsverzeichnis läuft im DEV-MODUS mit deaktivierter API-Authentifizierung!');
        return true;
    }
    return false;
}