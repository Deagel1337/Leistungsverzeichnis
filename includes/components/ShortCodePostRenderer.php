<?php

namespace Yehor\Leistungsverzeichnis\components;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;

class ShortCodePostRenderer {
    private $logic;

    public function __construct(ShortCodePostLogic $logic) {
        $this->logic = $logic;
    }

    private function renderShortcodePostCreation(array $shortcodes): string | bool {
        ob_start();

        echo '<div>';
            echo '<h3>Beitrag für Shortcode erstellen</h3>';
            echo '<form method="POST" action="">';
                echo '<div class="lvz-form-row">';
                    echo '<label for="shortcode_for_post" class="lvz-form-label">Shortcode:</label>';
                    echo '<select name="selected_shortcode" id="shortcode_for_post" class="lvz-wide-select">';
                        foreach ($shortcodes as $shortcode) {
                            echo '<option value="' . esc_attr($shortcode) . '">' . esc_html($shortcode) . '</option>';
                        }
                    echo '</select>';
                echo '</div>';
                // PLATZHALTER-ROW für optische Balance
                echo '<div class="lvz-form-row" style="opacity: 0.6;">';
                    echo '<label class="lvz-form-label">Info:</label>';
                    echo '<span style="font-style: italic; color: #666;" class="lvz-placeholder-span">Erstellt automatisch einen neuen Beitrag</span>';
                echo '</div>';

                echo '<input type="submit" name="create_post" value="Beitrag erstellen" class="button button-secondary">';
            echo '</form>';
        echo '</div>';

        return ob_get_clean();
    }

    private function renderShortcodePostPairer(array $shortcodes, array $posts): string | bool {
        ob_start();

        echo '<form method="POST" action="">';
        // Shortcode-Dropdown für Pairing
        echo '<div class="lvz-form-row">';
            echo '<label for="short_code" class="lvz-form-label">Shortcode:</label>';
            echo '<select name="short_code" id="short_code" class="lvz-wide-select">';
            foreach ($shortcodes as $short_code) {
                echo '<option value="' . esc_attr($short_code) . '">' . esc_html($short_code) . '</option>';
            }
            echo '</select>';
        echo '</div>';

        // Beitrag-Dropdown
        echo '<div class="lvz-form-row">';
            echo '<label for="post" class="lvz-form-label">Beitrag:</label>';
            echo '<select name="post" id="post" class="lvz-wide-select">';
                foreach ($posts as $post) {
                    echo '<option value="' . esc_attr($post->ID) . '">' . esc_html($post->post_title) . '</option>';
                }
            echo '</select>';
        echo '</div>';
        echo '<input type="submit" value="Paar erstellen" name="create_pair" class="button button-secondary">';
        echo '</form>';
        
        return ob_get_clean();
    }

    public function renderPairerComponent($shortcodes, $posts): string {
        ob_start();

        $filteredShortcodes = $this->logic->filterAlreadyPairedShortCodes($shortcodes);
        $filteredPosts = $this->logic->filterAlreadyPairedPosts($posts);
        $customShortcodes = ShortCodePostLogic::filterCustomRegisteredShortcodes();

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
                border-radius: 4px; /* ← Hinzugefügt für schönere Ecken */
            }
            .lvz-grid-wrapper {
                display: grid;
                grid-template-columns: 1fr 1fr; /* ← Besser als 50% 50% */
                gap: 20px; /* ← Einheitlicher Gap statt margin-left */
            }
            @media (max-width: 768px) {
                .lvz-grid-wrapper {
                    grid-template-columns: 1fr;
                }
            }
            .lvz-placeholder-span {
                width: 250px;
                padding: 4px;
            }
        </style>';

        echo '<div class="lvz-grid-wrapper">';
            // ERSTES FORMULAR: Beitrag für Shortcode erstellen
            echo '<div class="form-section">';
                echo $this->renderShortcodePostCreation($customShortcodes);
            echo '</div>';
            // ZWEITES FORMULAR: Shortcode und Post paaren
            echo '<div class="form-section">';
                echo '<h3>Shortcode und Beitrag Paare einteilen</h3>';
                echo $this->renderShortcodePostPairer($customShortcodes, $filteredPosts);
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

        $pairs = $this->logic->getAllPairs();
        $action = '';

        echo '<style>
            .lvz-tools { display:flex; gap:.5rem; align-items:center; margin:10px 0; }
            .lvz-search { max-width:280px; }
            .lvz-table { width:100%; border-collapse: collapse; }
            .lvz-table th, .lvz-table td { padding:8px; border-bottom:1px solid #e2e8f0; }
            .lvz-table th { text-align:left; }
            .lvz-row-actions { display:flex; gap:.5rem; }
            .lvz-muted { color:#64748b; }
            .lvz-button { margin-top:10px; }
            .lvz-sticky { position:sticky; top:0; background:#fff; z-index:1; }
            .delete-btn { background: #dc3545; color: white; border: none; padding: 4px 8px; cursor: pointer; border-radius: 3px; }
            .delete-btn:hover { background: #c82333; }
        </style>';

        if (!empty($pairs)) {
            // Top-Leiste: Suche + Bulk-Button
            echo '<div class="lvz-tools">
                    <input type="search" class="lvz-search" id="lvz-search" placeholder="Suchen… (Shortcode oder Titel)">
                    <button type="button" id="lvz-select-all">Alle auswählen</button>
                    <button type="button" id="lvz-select-none">Auswahl leeren</button>
                </div>';

            echo '<form method="POST" action="'. esc_url($action) .'">';
            // Nonce zum Schutz
            if (function_exists('wp_nonce_field')) {
                wp_nonce_field('lvz_insert_shortcodes', 'lvz_nonce');
            }

            echo '<table class="lvz-table" id="lvz-table">
                    <thead class="lvz-sticky">
                        <tr>
                            <th style="width:36px;"><input type="checkbox" id="lvz-check-master" aria-label="Alle auswählen"></th>
                            <th>Shortcode</th>
                            <th>Beitrag</th>
                            <th style="width:400px;">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>';

            foreach ($pairs as $pair) {
                if (empty($pair['short_code']) || empty($pair['post_id'])) {
                    continue;
                }
                $shortcode = $pair['short_code'];
                $post = get_post((int)$pair['post_id']);
                if (!$post) {
                    continue;
                }
                $title = $post->post_title ?: __('(Ohne Titel)', 'textdomain');

                echo '<tr data-shortcode="'. esc_attr($shortcode) .'" data-title="'. esc_attr($title) .'">
                        <td>
                            <input type="checkbox" name="lvz_items[]" value="'. esc_attr($shortcode . '|' . $post->ID) .'" aria-label="Auswählen">
                        </td>
                        <td><code>['. esc_html($shortcode) .']</code></td>
                        <td>'. esc_html($title) .' <span class="lvz-muted">#'. (int)$post->ID .'</span></td>
                        <td>
                            <div class="lvz-row-actions">
                                <button type="button" class="lvz-copy" data-copy="['. esc_attr($shortcode) .']">Kopieren</button>
                                <button name="insert_shortcode" value="'. esc_attr($shortcode . '|' . $post->ID) .'">Einfügen</button>
                                <a href="'. esc_url(get_edit_post_link($post->ID, '')) .'" target="_blank" rel="noopener">Beitrag öffnen</a>';
                
                // LÖSCH-FORM (wie in renderPairsList): Separates Mini-Formular für jeden Lösch-Button
                echo '          <form method="POST" action="" style="display: inline; margin: 0;">
                                    <input type="hidden" name="short_code" value="'. esc_attr($shortcode) .'">
                                    <input type="hidden" name="post" value="'. esc_attr($post->ID) .'">
                                    <input type="submit" name="delete_pair" value="Löschen" class="delete-btn" onclick="return confirm(\'Paar \\\''. esc_js($shortcode) .'\\\' wirklich löschen?\')">
                                </form>';
                
                echo '      </div>
                        </td>
                    </tr>';
            }

            echo    '</tbody>
                </table>';

            // Bulk-Submit Buttons  
            echo '<div style="margin-top: 15px; display: flex; gap: 10px;">
                    <button type="submit" class="lvz-button" name="insert_selected_shortcodes" value="1">Ausgewählte Shortcodes einfügen</button>
                </div>';

            echo '</form>'; // Schließt das Haupt-Formular

            // SEPARATES BULK-LÖSCH-FORMULAR
            echo '<form method="POST" action="" style="display: inline;">
                    <button type="submit" class="lvz-button delete-btn" name="delete_selected_pairs" value="1" onclick="return confirm(\'Ausgewählte Paare wirklich löschen?\')">Ausgewählte Paare löschen</button>
                </form>';

            // JavaScript bleibt gleich...
            echo '<script>
            (function(){
            const q = document.getElementById("lvz-search");
            const tbody = document.querySelector("#lvz-table tbody");
            const rows = Array.from(tbody.querySelectorAll("tr"));
            const master = document.getElementById("lvz-check-master");

            // Live-Suche
            q && q.addEventListener("input", function(){
                const needle = this.value.toLowerCase();
                rows.forEach(tr => {
                const s = (tr.dataset.shortcode || "").toLowerCase();
                const t = (tr.dataset.title || "").toLowerCase();
                tr.style.display = (s.includes(needle) || t.includes(needle)) ? "" : "none";
                });
            });

            // Copy-Buttons
            tbody.addEventListener("click", async (e) => {
                const btn = e.target.closest(".lvz-copy");
                if (!btn) return;
                const text = btn.getAttribute("data-copy") || "";
                try {
                await navigator.clipboard.writeText(text);
                btn.textContent = "Kopiert!";
                setTimeout(() => btn.textContent = "Kopieren", 1200);
                } catch(err) {
                alert("Kopieren fehlgeschlagen: " + err);
                }
            });

            // Master-Checkbox
            master && master.addEventListener("change", function(){
                tbody.querySelectorAll(\'input[type="checkbox"]\').forEach(cb => cb.checked = master.checked);
            });

            // Schnell-Tools
            const selAll = document.getElementById("lvz-select-all");
            const selNone = document.getElementById("lvz-select-none");
            selAll && selAll.addEventListener("click", () => {
                tbody.querySelectorAll(\'input[type="checkbox"]\').forEach(cb => cb.checked = true);
                if (master) master.checked = true;
            });
            selNone && selNone.addEventListener("click", () => {
                tbody.querySelectorAll(\'input[type="checkbox"]\').forEach(cb => cb.checked = false);
                if (master) master.checked = false;
            });
            })();
            </script>';
        } else {
            echo '<p>Keine Paare gefunden.</p>';
        }

        return ob_get_clean();
    }
}