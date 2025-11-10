<?php
namespace Yehor\Leistungsverzeichnis\admin;

use Yehor\Leistungsverzeichnis\components\ShortcodePostsPairer;
use Yehor\Leistungsverzeichnis\components\ShortcodePostLogic;
use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;

// Sicherheitscheck
if (!defined('ABSPATH')) {
    exit;
}

// CSS, um ein Element aufklappbar zu machen
add_action('admin_footer', function () {
    ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const headers = document.querySelectorAll('.json-history-container h2');
            headers.forEach(header => {
                header.addEventListener('click', function () {
                    const list = this.nextElementSibling;
                    if (list.style.display === 'none' || list.style.display === '') {
                        list.style.display = 'block';
                    } else {
                        list.style.display = 'none';
                    }
                });
            });
        });
    </script>
    <?php
});

add_action('admin_head', function () {
    ?>
    <style>
        .json-history-container h2 {
            cursor: pointer;
            background-color: #f1f1f1;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin: 0;
        }

        .json-history-container h2:hover {
            background-color: #e1e1e1;
        }

        .json-history-list {
            margin-top: 10px;
        }
    </style>
    <?php
});

// Funktion zum Abrufen der registrierten Shortcodes
function getShortcodes(): array {
    global $shortcode_tags; // WordPress speichert alle registrierten Shortcodes in dieser globalen Variable
    return array_keys($shortcode_tags); // Gibt die Namen aller registrierten Shortcodes zurück
}

function renderPluginReadme(JsonOptionAndFileStorage $jsonStorage) {
    $hasJsonData = !empty($jsonStorage->doesJsonFileExists());
    $shortcodeCount = count(ShortcodePostLogic::filterCustomRegisteredShortcodes());
    $permalinkStructure = get_option('permalink_structure');

    ob_start();

    echo '
        <style>
            .text-section {
                margin-bottom: 20px;
                padding: 15px;
                border: 1px solid #ddd;
                background: #f9f9f9;
                border-radius: 5px;
            }
            .text-section ul {
                margin-left: 20px;
            }
            .text-section li {
                margin-bottom: 10px;
                line-height: 1.5;
            }
            .requirement-status {
                font-weight: bold;
                padding: 3px 8px;
                border-radius: 4px;
                font-size: 11px;
                margin-left: 10px;
            }
            .status-ok {
                background: #d4edda;
                color: #155724;
            }
            .status-warning {
                background: #fff3cd;
                color: #856404;
            }
            .status-error {
                background: #f8d7da;
                color: #721c24;
            }
            .requirement-details {
                font-size: 13px;
                color: #666;
                margin-top: 4px;
            }
            .api-info {
                background: #f0f8ff;
                border: 1px solid #0073aa;
                border-radius: 4px;
                padding: 12px;
                margin-top: 15px;
            }
            .api-info code {
                background: #e8f4f8;
                padding: 2px 6px;
                border-radius: 3px;
                font-family: monospace;
            }
            .api-info[open] {
                border-color: #005a87;
            }
            
            .api-info summary {
                cursor: pointer;
                font-weight: bold;
                padding: 8px 0;
                user-select: none;
                color: #0073aa;
                outline: none;
            }
            
            .api-info summary:hover {
                color: #005a87;
            }
            
            .api-info summary::-webkit-details-marker {
                color: #0073aa;
            }
            
            /* Smooth Animation beim Aufklappen */
            .api-info[open] summary ~ * {
                animation: slideDown 0.3s ease-in-out;
            }
            
            @keyframes slideDown {
                from {
                    opacity: 0;
                    margin-top: -10px;
                }
                to {
                    opacity: 1;
                    margin-top: 10px;
                }
            }
        </style>
        <div class="text-section">
            <h3>📋 Voraussetzungen für Shortcode-Post-Pairing:</h3>
            <ul>
                <li>
                    <strong>Permalink-Struktur:</strong> WordPress-Einstellungen → Permalinks → "Beitragsname" aktiviert
                    <span class="requirement-status ' . ($permalinkStructure ? 'status-ok">✓ Aktiv' : 'status-error">✗ Nicht aktiv') . '</span>
                    <div class="requirement-details">Wird benötigt für SEO-freundliche URLs der erstellten Beiträge</div>
                </li>
                <li>
                    <strong>JSON-Daten:</strong> Gültige Shortcode-Definitionen in JSON-Format verfügbar
                    <span class="requirement-status ' . ($hasJsonData ? 'status-ok">✓ Verfügbar' : 'status-error">✗ Keine Daten') . '</span>
                    <div class="requirement-details">Quelle für Shortcode-Metadaten (schnittstelle, modul, leistung, etc.)</div>
                </li>
                <li>
                    <strong>Registrierte Shortcodes:</strong> Shortcodes erfolgreich in WordPress registriert
                    <span class="requirement-status ' . ($shortcodeCount > 0 ? 'status-ok">✓ ' . $shortcodeCount . ' gefunden' : 'status-error">✗ Keine gefunden') . '</span>
                    <div class="requirement-details">Shortcodes müssen vor dem Pairing registriert werden</div>
                </li>
                <li>
                    <strong>Benutzerrechte:</strong> Berechtigung zum Erstellen und Bearbeiten von Beiträgen
                    <span class="requirement-status ' . (current_user_can('edit_posts') ? 'status-ok">✓ Berechtigt' : 'status-error">✗ Keine Berechtigung') . '</span>
                    <div class="requirement-details">Wird für automatische Post-Erstellung benötigt</div>
                </li>
                <li>
                    <strong>WordPress Version:</strong> Version 5.0+ für optimale Gutenberg-Kompatibilität
                    <span class="requirement-status ' . (version_compare(get_bloginfo('version'), '5.0', '>=') ? 'status-ok">✓ ' . get_bloginfo('version') : 'status-warning">⚠ ' . get_bloginfo('version')) . '</span>
                    <div class="requirement-details">Ältere Versionen funktionieren, aber mit eingeschränkten Features</div>
                </li>
            </ul>
            <details class="api-info" style="margin-top: 15px; padding: 10px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 0 4px 4px 0;">
                <summary style="cursor: pointer; font-weight: bold; padding: 8px 0; user-select: none; color: #856404;">
                    ⚙️ Deinstallations-Einstellungen
                </summary>
                <div style="margin-top: 10px;">
                    <form method="POST" action="">
                        ' . wp_nonce_field('shortcode_settings_action', 'shortcode_settings_nonce', true, false) . '
                        <label for="keep_shortcodes_after_uninstall">
                            <input 
                                type="checkbox" 
                                id="keep_shortcodes_after_uninstall" 
                                name="keep_shortcodes_after_uninstall" 
                                value="1"
                                ' . checked(get_option('keep_shortcodes_after_uninstall', false), true, false) . '
                            >
                            Sollen nach dem Deinstallieren des Plugins die Shortcodes in den Posts bleiben?
                        </label>
                        <p style="margin: 10px 0 0 25px; font-size: 12px; color: #666;">
                            <strong>Hinweis:</strong> Wenn deaktiviert, werden Shortcodes beim Löschen durch ihren gerenderten Inhalt ersetzt.
                        </p>
                        <p style="margin-top: 10px;">
                            <button type="submit" name="save_shortcode_settings" class="button button-primary">
                                Einstellung speichern
                            </button>
                        </p>
                    </form>
                </div>
            </details>
            <div style="margin-top: 15px; padding: 10px; background: #e7f3ff; border-left: 4px solid #2196F3; border-radius: 0 4px 4px 0;">
                <strong>💡 Tipp:</strong> Alle grünen Häkchen bedeuten, dass Sie bereit sind, Shortcode-Post-Paare zu erstellen!
            </div>

            <details class="api-info" style="background: #f0f8ff; border: 1px solid #0073aa; border-radius: 4px; padding: 12px; margin-top: 15px;">
                <summary style="cursor: pointer; font-weight: bold; padding: 5px 0; user-select: none;">
                    🔌 REST API Endpunkte für Shortcode-Verwaltung
                </summary>
                <div style="margin-top: 10px;">
                    <p><strong>Shortcodes registrieren:</strong></p>
                    <p><code>POST ' . home_url('/wp-json/module-importer/v1/short-codes') . '</code></p>
                    <p><strong>Authentifizierung:</strong> Application Password erforderlich</p>
                    <p>
                        📖 <strong>Application Password Setup:</strong> 
                        <a href="https://make.wordpress.org/core/2020/11/05/application-passwords-integration-guide/" target="_blank">WordPress Dokumentation</a> | 
                        <a href="https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/#application-passwords" target="_blank">REST API Auth Guide</a>
                    </p>
                    <p><strong>Schritte:</strong></p>
                    <ol style="margin-left: 20px; font-size: 13px;">
                        <li>WordPress Admin → Benutzer → Ihr Profil</li>
                        <li>Scrollen Sie zu "Application Passwords"</li>
                        <li>Geben Sie einen Namen ein (z.B. "Shortcode API")</li>
                        <li>Klicken Sie "Add New Application Password"</li>
                        <li>Kopieren Sie das generierte Passwort (wird nur einmal angezeigt!)</li>
                        <li>Verwenden Sie Benutzername:Passwort für Basic Auth</li>
                    </ol>
                </div>
            </details>
        </div>
    ';

    return ob_get_clean();
}

function renderShortcodePairerComponent() {
       // Checkbox-Einstellung verarbeiten
    if (isset($_POST['save_shortcode_settings'])) {
        // Nonce-Prüfung für Sicherheit
        if (!isset($_POST['shortcode_settings_nonce']) || 
            !wp_verify_nonce($_POST['shortcode_settings_nonce'], 'shortcode_settings_action')) {
            wp_die('Sicherheitsüberprüfung fehlgeschlagen!');
        }

        // Checkbox-Wert speichern (wenn nicht gesetzt = false)
        $keep_shortcodes = isset($_POST['keep_shortcodes_after_uninstall']) ? true : false;
        update_option('keep_shortcodes_after_uninstall', $keep_shortcodes);

        // Erfolgsmeldung hinzufügen
        add_settings_error(
            'shortcode_settings',
            'settings_updated',
            'Einstellungen wurden gespeichert.',
            'success'
        );
    }

    ob_start();

    $shortcodes = getShortcodes();
    $jsonStorage = new JsonOptionAndFileStorage();
    $posts = get_posts([
        'post_type'      => 'post',
        'posts_per_page' => -1,
        'post_status'    => ['publish', 'draft', 'pending', 'future']
    ]);

    // Handler ausführen
    $shortcodePostPairer = new ShortcodePostsPairer($jsonStorage, $posts, $shortcodes, 'shortcode_pairs');
    // TODO: Alle Handler zusammenfassen. Reflejction in Wordpress anschauen
    $postHandled = $shortcodePostPairer->handlePostRequest();
    $pairHandled = $shortcodePostPairer->handlePairRequest();
    $allPairHandled = $shortcodePostPairer->handleAllPairRequest();
    $insertHandled = $shortcodePostPairer->handleInsertShortcodeRequest();
    $deleteHandled = $shortcodePostPairer->handleDeleteRequest();
    $insertSelectedShortcodesRequests = $shortcodePostPairer->handleInsertSelectedShortcodesRequest();
    $handleSelectedPairsRequest = $shortcodePostPairer->handleDeleteSelectedPairsRequest();

    echo renderPluginReadme($jsonStorage);
    echo '<h1>Shortcode und Beitrag Paare</h1>';
    
    // Nachrichten anzeigen
    $messages = $shortcodePostPairer->getMessages();

    if (!empty($messages)) {
        foreach ($messages as $message) {
            $class = $message['type'] === 'error' ? 'notice-error' : 'notice-success';
            echo "<div class='notice {$class} is-dismissible'><p>{$message['content']}</p></div>";
        }
    }
    // Schauen, ob die Funktion auch die short codes nutzen und wenn ja dann hier 
    echo $shortcodePostPairer->renderPairerComponent($shortcodes, $posts);
    echo '<h1>Shortcode und Post Paare</h1>';
    echo $shortcodePostPairer->renderShortcodeInsertion();

    return ob_get_clean();
}