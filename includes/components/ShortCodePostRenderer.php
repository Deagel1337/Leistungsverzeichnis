<?php

namespace Yehor\Leistungsverzeichnis\components;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;

class ShortCodePostRenderer {
    private $logic;

    public function __construct(ShortCodePostLogic $logic) {
        $this->logic = $logic;
    }

    public function renderPairerComponent($short_codes, $posts): string {
        ob_start();

        $filtered_short_codes = $this->logic->filterAlreadyPairedShortCodes($short_codes);
        $filtered_posts = $this->logic->filterAlreadyPairedPosts($posts);

        echo '<style>
            .lvz-form-row {
                display: flex;
                align-items: center;
                margin-bottom: 16px;
                gap: 10px;
            }
            .lvz-form-label {
                min-width: 120px;
                font-weight: bold;
            }
            .lvz-wide-select {
                width: 250px;
                padding: 4px;
            }
            .form-section {
                margin-bottom: 20px;
                padding: 15px;
                border: 1px solid #ddd;
                background: #f9f9f9;
            }
        </style>';

        echo '<div>';
        echo '<h2>Shortcode und Beitrag Paare einteilen</h2>';

        // ERSTES FORMULAR: Beitrag für Shortcode erstellen
        echo '<div class="form-section">';
        echo '<h3>Beitrag für Shortcode erstellen</h3>';
        echo '<form method="POST" action="">';
        echo '<div class="lvz-form-row">';
        echo '<label for="shortcode_for_post" class="lvz-form-label">Shortcode:</label>';
        echo '<select name="selected_shortcode" id="shortcode_for_post" class="lvz-wide-select">';

        foreach ($filtered_short_codes as $short_code) {
            echo '<option value="' . esc_attr($short_code) . '">' . esc_html($short_code) . '</option>';
        }
        
        echo '</select>';
        echo '<input type="submit" name="create_post" value="Beitrag erstellen" class="button button-secondary">';
        echo '</div>';
        echo '</form>';
        echo '</div>';

        // ZWEITES FORMULAR: Shortcode und Post paaren
        echo '<div class="form-section">';
        echo '<h3>Shortcode und Post paaren</h3>';
        echo '<form method="POST" action="">';
        
        // Shortcode-Dropdown für Pairing
        echo '<div class="lvz-form-row">';
        echo '<label for="short_code" class="lvz-form-label">Shortcode:</label>';
        echo '<select name="short_code" id="short_code" class="lvz-wide-select">';
        
        foreach ($filtered_short_codes as $short_code) {
            echo '<option value="' . esc_attr($short_code) . '">' . esc_html($short_code) . '</option>';
        }
        
        echo '</select>';
        echo '</div>';

        // Beitrag-Dropdown
        echo '<div class="lvz-form-row">';
        echo '<label for="post" class="lvz-form-label">Beitrag:</label>';
        echo '<select name="post" id="post" class="lvz-wide-select">';
        
        foreach ($filtered_posts as $post) {
            echo '<option value="' . esc_attr($post->ID) . '">' . esc_html($post->post_title) . '</option>';
        }
        
        echo '</select>';
        echo '</div>';
        echo '<input type="submit" value="Paar erstellen" name="create_pair">';
        echo '</form>';
        echo '</div>';

        echo '</div>';

        return ob_get_clean();
    }

    public function renderPairsList(): string {
        ob_start();

        $short_code_posts_pairs = $this->logic->getAllPairs();

        if (!empty($short_code_posts_pairs)) {
            echo '<div class="scrollable-list">';
            foreach ($short_code_posts_pairs as $pair) {
                if (!isset($pair['short_code']) || !isset($pair['post_id'])) {
                    continue;
                }

                $short_code = $pair['short_code'];
                $post = get_post($pair['post_id']);

                if (!$short_code || !$post) {
                    continue;
                }

                echo '<div class="pair-item">';
                echo '<form method="POST" action="">';
                echo '<div>';
                echo '<h3>Shortcode: ' . esc_html($short_code) . '</h3>';
                echo '<p>Beitrag: ' . esc_html($post->post_title) . '</p>';
                echo '</div>';
                echo '<input type="hidden" name="short_code" value="' . esc_attr($short_code) . '">';
                echo '<input type="hidden" name="post" value="' . esc_attr($post->ID) . '">';
                echo '<input type="submit" name="delete_pair" value="Paar löschen">';
                echo '</form>';
                echo '</div>';
            }
            echo '</div>';

            echo '<style>
                .scrollable-list {
                    max-height: 300px;
                    overflow-y: auto;
                    border: 1px solid #ccc;
                    padding: 10px;
                    background: #f9f9f9;
                }
                .pair-item {
                    border-bottom: 1px solid #e1e1e1;
                    padding: 8px 0;
                }
                .pair-item form {
                    margin: 0;
                }
                .pair-item:last-child {
                    border-bottom: none;
                }
            </style>';
        } else {
            echo '<p>Keine Paare gefunden.</p>';
        }

        return ob_get_clean();
    }

    public function renderShortcodeInsertion(): string {
        ob_start();

        $short_code_posts_pairs = $this->logic->getAllPairs();

        echo '<style>
            .lvz-button {
                margin-top: 10px;
            }
        </style>';

        if (!empty($short_code_posts_pairs)) {
            echo '<div class="scrollable-list">';
            foreach ($short_code_posts_pairs as $pair) {
                if (!isset($pair['short_code']) || !isset($pair['post_id'])) {
                    continue;
                }

                $short_code = $pair['short_code'];
                $post = get_post($pair['post_id']);

                if (!$short_code || !$post) {
                    continue;
                }

                echo '<div class="pair-item">';
                echo '<form method="POST" action="">';
                echo '<div>';
                echo '<h3>Shortcode: ' . esc_html($short_code) . '</h3>';
                echo '<p>Beitrag: ' . esc_html($post->post_title) . '</p>';
                echo '</div>';
                echo '<input type="hidden" name="short_code" value="' . esc_attr($short_code) . '">';
                echo '<input type="hidden" name="post" value="' . esc_attr($post->ID) . '">';
                echo '<input type="submit" name="insert_shortcode" value="Shortcode einfügen">';
                echo '</form>';
                echo '</div>';
            }
            echo '</div>';

            echo '<form method="POST" action="">';
            echo '<input type="submit" class="lvz-button" name="insert_all_shortcodes" value="Alle Shortcodes einfügen">';
            echo '</form>';
        } else {
            echo '<p>Keine Paare gefunden.</p>';
        }

        return ob_get_clean();
    }
}