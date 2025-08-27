<?php

namespace Yehor\Leistungsverzeichnis\components;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;

class ShortCodePostLogic {
    private $json_storage;
    private $optionName;

    public function __construct(JsonOptionAndFileStorage $json_storage, $optionName) {
        $this->json_storage = $json_storage;
        $this->optionName = $optionName;
    }

    public function pairShortCodeAndPost($short_code, $post_id): bool {
        if ($short_code && $post_id) {
            $short_code_post_pair = [
                'short_code' => $short_code,
                'post_id' => $post_id,
            ];
            $this->json_storage->save_short_code_and_post_pair($short_code_post_pair, $this->optionName);
            return true;
        }
        return false;
    }

    public function unpairShortCodeAndPost($short_code): bool {
        return $this->json_storage->delete_short_code_post_pair($short_code, $this->optionName);
    }

    public function getShortCodePostPair($short_code): array | null {
        return $this->json_storage->get_short_code_pair($short_code, $this->optionName);
    }

    public function getAllPairs(): array {
        return $this->json_storage->get_all_short_code_post_pairs($this->optionName);
    }

    public function filterAlreadyPairedShortCodes($short_codes): array {
        $paired_short_codes = array_column($this->getAllPairs(), 'short_code');
        return array_filter($short_codes, function($short_code) use ($paired_short_codes) {
            return !in_array($short_code, $paired_short_codes);
        });
    }

    public function filterAlreadyPairedPosts($posts): array {
        $pairs = $this->getAllPairs();
        $paired_post_ids = array_map(function($pair) {
            return (int) $pair['post_id'];
        }, $pairs);

        return array_filter($posts, function($post) use ($paired_post_ids) {
            return !in_array((int) $post->ID, $paired_post_ids, true);
        });
    }

    public function insertShortCodeIntoPost($short_code_post_pair): bool {
        $post_id = $short_code_post_pair['post_id'];
        $post = get_post($post_id);

        if($post) {
            if (!$this->checkIfShortcodeIsInserted($short_code_post_pair)) {
                $post->post_content .= "\n[" . $short_code_post_pair['short_code'] . "]";
                return (bool) wp_update_post($post);
            }
        }
        return false;
    }

    public function checkIfShortcodeIsInserted($short_code_post_pair): bool {
        $post_id = $short_code_post_pair['post_id'];
        $post = get_post($post_id);

        if ($post) {
            return strpos($post->post_content, $short_code_post_pair['short_code']) !== false;
        }
        return false;
    }

    public function removeShortcodeFromPost($short_code_post_pair): bool {
        $post_id = $short_code_post_pair['post_id'];
        $post = get_post($post_id);

        if ($post) {
            $post->post_content = str_replace($short_code_post_pair['short_code'], '', $post->post_content);
            return (bool) wp_update_post($post);
        }
        return false;
    }

    public function insertAllShortcodes(): array {
        $all_pairs = $this->getAllPairs();
        $success = [];
        $already = [];
        $failed = [];

        foreach ($all_pairs as $pair) {
            $post_id = $pair['post_id'];
            $short_code = $pair['short_code'];
            $post = get_post($post_id);

            if (!$post) {
                $failed[] = $short_code . ' → ' . $post_id . ' (Beitrag nicht gefunden)';
                continue;
            }

            if ($this->checkIfShortcodeIsInserted($pair)) {
                $already[] = $short_code . ' → ' . $post->post_title;
                continue;
            }

            if ($this->insertShortCodeIntoPost($pair)) {
                $success[] = $short_code . ' → ' . $post->post_title;
            } else {
                $failed[] = $short_code . ' → ' . $post->post_title;
            }
        }

        return [
            'success' => $success,
            'already' => $already,
            'failed' => $failed
        ];
    }
}