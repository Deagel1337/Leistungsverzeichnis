<?php

if(!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'vendor/autoload.php';

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;

$optionName = 'leistungsverzeichnis_json';
$pairsOptionName = 'shortcode_pairs';
$keepShortcodesOption = 'keep_shortcodes_after_uninstall';

$keepShortcodes = get_option($keepShortcodesOption, false);

if (!$keepShortcodes) {
    expandShortcodesInAllPosts();
}

delete_option($optionName);
delete_option($pairsOptionName);
delete_option($keepShortcodesOpion);

deleteJsonFile();

/**
 * Ersetzt alle Shortcodes durch ihren gerenderten Inhalt in allen Posts
 */
function expandShortcodesInAllPosts() {
    $storage = new JsonOptionAndFileStorage([]);
    $pairs = $storage->getAllShortCodePostPairs('shortcode_pairs');
    
    foreach ($pairs as $pair) {
        if (empty($pair['post_id']) || empty($pair['shortcode'])) {
            continue;
        }
        
        $postId = (int) $pair['post_id'];
        $shortcode = (string) $pair['shortcode'];
        
        expandShortcodeInPost($postId, $shortcode);
    }
}

/**
 * Ersetzt einen Shortcode durch seinen Inhalt in einem Post
 */
function expandShortcodeInPost($postId, $shortcodeTag) {
    $post = get_post($postId);
    
    if (!$post || 'revision' === $post->post_type) {
        return false;
    }
    
    $content = $post->post_content;
    
    // Shortcode durch gerenderten Inhalt ersetzen
    if (shortcode_exists($shortcodeTag)) {
        // Nutze do_shortcode um den Shortcode zu rendern
        $pattern = get_shortcode_regex([$shortcodeTag]);
        $content = preg_replace_callback(
            '/' . $pattern . '/s',
            function($matches) {
                // $matches[0] = kompletter Shortcode
                // Rendere den Shortcode
                return do_shortcode($matches[0]);
            },
            $content
        );
        
        // Aktualisiere den Post
        wp_update_post([
            'ID' => $postId,
            'post_content' => $content,
        ]);
        
        return true;
    }
    
    return false;
}

/**
 * Löscht die JSON-Datei aus dem Upload-Verzeichnis
 */
function deleteJsonFile() {
    $uploadDir = wp_upload_dir();
    $baseDir = trailingslashit($uploadDir['basedir']) . 'leistungsverzeichnis/';
    $filePath = $baseDir . 'leistungsverzeichnis.json';
    
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    // Lösche auch das Verzeichnis, wenn es leer ist
    if (is_dir($baseDir) && count(scandir($baseDir)) === 2) { // nur . und ..
        rmdir($baseDir);
    }
}
