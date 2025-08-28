<?php

namespace Yehor\Leistungsverzeichnis\components;

class ShortCodePostHandler {
    private $logic;
    private $messages = [];

    public function __construct(ShortCodePostLogic $logic) {
        $this->logic = $logic;
    }

    public function getMessages(): array {
        return $this->messages;
    }

    public function handlePairRequest(): bool {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_pair'])) {
            $short_code = sanitize_text_field($_POST['short_code']);
            $post_id = intval($_POST['post']);

            if ($short_code && $post_id) {
                if ($this->logic->pairShortCodeAndPost($short_code, $post_id)) {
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
            $short_code = isset($_POST['short_code']) ? sanitize_text_field($_POST['short_code']) : '';

            if (empty($short_code)) {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'ShortCode muss angegeben werden.'
                ];
                return true;
            }

            if ($this->logic->unpairShortCodeAndPost($short_code)) {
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
            $short_code = sanitize_text_field($_POST['short_code']);
            $shortcode_post_pair = $this->logic->getShortCodePostPair($short_code);
            $post_id = intval($_POST['post']);
            $post = get_post($post_id);

            if ($short_code && $post && $shortcode_post_pair) {
                if (!$this->logic->checkIfShortcodeIsInserted($shortcode_post_pair)) {
                    if ($this->logic->insertShortCodeIntoPost($shortcode_post_pair)) {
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
            
            $result = $this->logic->createPostForShortcode($selectedShortcode);

            if($result) {
                $this->messages[] = [
                    'type' => 'success',
                    'content' => 'Beitrag wurde erfolgreich erstellt!'
                ];
                return true;
            }
            else {
                $this->messages[] = [
                    'type' => 'error',
                    'content' => 'Fehler beim Erstellen des Beitrags.'
                ];
            }
        }
        return false;
    }
}