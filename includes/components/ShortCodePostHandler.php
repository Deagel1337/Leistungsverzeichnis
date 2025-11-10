<?php

namespace Yehor\Leistungsverzeichnis\components;

class ShortcodePostHandler {
    private $logic;
    private $messages = [];

    public function __construct(ShortcodePostLogic $logic) {
        $this->logic = $logic;
    }

    public function getMessages(): array {
        return $this->messages;
    }

    public function handlePairRequest(): bool {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_pair'])) {
            $shortcode = sanitize_text_field($_POST['shortcode']);
            $postId = intval($_POST['post']);

            if ($shortcode && $postId) {
                if ($this->logic->pairShortCodeAndPost($shortcode, $postId)) {
                    $this->messages[] = [
                        'type' => 'success',
                        'content' => 'Das Paar wurde erfolgreich erstellt.'
                    ];
                } else {
                    $this->messages[] = [
                        'type' => 'error',
                        'content' => 'Fehler beim Erstellen des Paares.'
                    ];
                }
            } else {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Ungültiger Shortcode oder Beitrag.'
                ];
            }
            return true;
        }
        return false;
    }

    public function handleDeleteRequest(): bool {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_pair'])) {
            $shortcode = isset($_POST['shortcode']) ? sanitize_text_field($_POST['shortcode']) : '';

            if (empty($shortcode)) {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'ShortCode muss angegeben werden.'
                ];
                return true;
            }

            if ($this->logic->unpairShortCodeAndPost($shortcode)) {
                $this->messages[] = [
                    'type' => 'success',
                    'content' => 'Paar wurde erfolgreich gelöscht.'
                ];
            } else {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Fehler beim Löschen des Paares.'
                ];
            }
            return true;
        }
        return false;
    }

    public function handleInsertShortcodeRequest(): bool {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert_shortcode'])) {
            $shortcode = sanitize_text_field($_POST['shortcode']);
            $shortcodePostPair = $this->logic->getShortCodePostPair($shortcode);
            $postId = intval($_POST['post']);
            $post = get_post($postId);

            if ($shortcode && $post && $shortcodePostPair) {
                if (!$this->logic->checkIfShortcodeIsInserted($shortcodePostPair)) {
                    if ($this->logic->insertShortCodeIntoPost($shortcodePostPair)) {
                        $this->messages[] = [
                            'type' => 'success',
                            'content' => 'Shortcode erfolgreich eingefügt.'
                        ];
                    } else {
                        $this->messages[] = [
                            'type' => 'error',
                            'content' => 'Fehler beim Einfügen des Shortcodes.'
                        ];
                    }
                } else {
                    $this->messages[] = [
                        'type' => 'warning',
                        'content' => 'Shortcode bereits im Beitrag vorhanden.'
                    ];
                }
            } else {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Ungültiger Shortcode oder Beitrag.'
                ];
            }
            return true;
        }
        return false;
    }

    public function handleAllPairRequest(): bool {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert_all_shortcodes'])) {
            $results = $this->logic->insertAllShortcodes();

            if (!empty($results['success'])) {
                $this->messages[] = [
                    'type' => 'success',
                    'content' => 'Erfolgreich eingefügt:<br>' . implode('<br>', array_map('esc_html', $results['success']))
                ];
            }
            if (!empty($results['already'])) {
                $this->messages[] = [
                    'type' => 'warning',
                    'content' => 'Bereits vorhanden:<br>' . implode('<br>', array_map('esc_html', $results['already']))
                ];
            }
            if (!empty($results['failed'])) {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Fehlgeschlagen:<br>' . implode('<br>', array_map('esc_html', $results['failed']))
                ];
            }
            return true;
        }
        return false;
    }

    public function handlePostRequest(): bool {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_post'])) {
            $selectedShortcode = isset($_POST['selected_shortcode']) ? sanitize_text_field($_POST['selected_shortcode']) : '';
            
            if (empty($selectedShortcode)) {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Kein Shortcode ausgewählt.'
                ];
                return true;
            }
            
            // ✅ Erstelle Post und erhalte Post-ID
            $postId = $this->logic->createPostForShortcode($selectedShortcode);

            if ($postId && is_numeric($postId)) {
                // ✅ Erstelle automatisch das Paar
                $pairCreated = $this->logic->pairShortCodeAndPost($selectedShortcode, $postId);
                
                if ($pairCreated) {
                    $this->messages[] = [
                        'type' => 'success',
                        'content' => "Beitrag und Paar für Shortcode '{$selectedShortcode}' erfolgreich erstellt (Post-ID: {$postId})!"
                    ];
                } else {
                    $this->messages[] = [
                        'type' => 'warning',
                        'content' => "Beitrag erstellt (ID: {$postId}), aber Paar konnte nicht gespeichert werden."
                    ];
                }
                return true;
            } else {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Fehler beim Erstellen des Beitrags.'
                ];
            }
        }
        return false;
    }

    public function handleInsertSelectedShortcodesRequest(): bool {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert_selected_shortcodes'])) {
            // Nonce-Prüfung
            if (!wp_verify_nonce($_POST['lvz_nonce'] ?? '', 'lvz_insert_shortcodes')) {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Sicherheitsprüfung fehlgeschlagen.'
                ];
                return true;
            }

            $selectedItems = $_POST['lvz_items'] ?? [];
            
            if (empty($selectedItems)) {
                $this->messages[] = [
                    'type' => 'warning',
                    'content' => 'Keine Shortcodes ausgewählt.'
                ];
                return true;
            }

            $success = [];
            $already = [];
            $failed = [];

            foreach ($selectedItems as $item) {
                // Format: "shortcode|post_id"
                $parts = explode('|', $item);
                if (count($parts) !== 2) {
                    continue;
                }

                $shortcode = sanitize_text_field($parts[0]);
                $postId = intval($parts[1]);
                
                $shortcodePostPair = $this->logic->getShortCodePostPair($shortcode);
                $post = get_post($postId);

                if (!$shortcodePostPair || !$post) {
                    $failed[] = $shortcode . ' → Post #' . $postId . ' (nicht gefunden)';
                    continue;
                }

                if ($this->logic->checkIfShortcodeIsInserted($shortcodePostPair)) {
                    $already[] = $shortcode . ' → ' . $post->post_title;
                    continue;
                }

                if ($this->logic->insertShortCodeIntoPost($shortcodePostPair)) {
                    $success[] = $shortcode . ' → ' . $post->post_title;
                } else {
                    $failed[] = $shortcode . ' → ' . $post->post_title;
                }
            }

            // Ergebnis-Nachrichten
            if (!empty($success)) {
                $this->messages[] = [
                    'type' => 'success',
                    'content' => 'Erfolgreich eingefügt (' . count($success) . '):<br>' . implode('<br>', array_map('esc_html', $success))
                ];
            }
            if (!empty($already)) {
                $this->messages[] = [
                    'type' => 'warning',
                    'content' => 'Bereits vorhanden (' . count($already) . '):<br>' . implode('<br>', array_map('esc_html', $already))
                ];
            }
            if (!empty($failed)) {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Fehlgeschlagen (' . count($failed) . '):<br>' . implode('<br>', array_map('esc_html', $failed))
                ];
            }

            return true;
        }
        return false;
    }

    public function handleDeleteSelectedPairsRequest(): bool {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected_pairs'])) {
            $selectedItems = $_POST['lvz_items'] ?? [];
            
            if (empty($selectedItems)) {
                $this->messages[] = [
                    'type' => 'warning',
                    'content' => 'Keine Paare zum Löschen ausgewählt.'
                ];
                return true;
            }

            $success = [];
            $failed = [];

            foreach ($selectedItems as $item) {
                // Format: "shortcode|post_id"
                $parts = explode('|', $item);
                if (count($parts) !== 2) {
                    continue;
                }

                $shortcode = sanitize_text_field($parts[0]);
                $postId = intval($parts[1]);
                $post = get_post($postId);
                $postTitle = $post ? $post->post_title : "Post #$postId";

                if ($this->logic->unpairShortCodeAndPost($shortcode)) {
                    $success[] = $shortcode . ' → ' . $postTitle;
                } else {
                    $failed[] = $shortcode . ' → ' . $postTitle;
                }
            }

            // Ergebnis-Nachrichten
            if (!empty($success)) {
                $this->messages[] = [
                    'type' => 'success',
                    'content' => 'Erfolgreich gelöscht (' . count($success) . '):<br>' . implode('<br>', array_map('esc_html', $success))
                ];
            }
            if (!empty($failed)) {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Löschen fehlgeschlagen (' . count($failed) . '):<br>' . implode('<br>', array_map('esc_html', $failed))
                ];
            }

            return true;
        }
        return false;
    }
}