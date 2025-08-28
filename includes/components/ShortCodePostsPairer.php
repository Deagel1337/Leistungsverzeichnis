<?php

namespace Yehor\Leistungsverzeichnis\components;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;
use Yehor\Leistungsverzeichnis\components\ShortCodePostHandler;
use Yehor\Leistungsverzeichnis\components\ShortCodePostLogic;
use Yehor\Leistungsverzeichnis\components\ShortCodePostRenderer;

class ShortCodePostsPairer {
    private $logic;
    private $handler;
    private $renderer;

    public function __construct(JsonOptionAndFileStorage $json_storage, $posts, $short_codes, $optionName) {
        $this->logic = new ShortCodePostLogic($json_storage, $optionName);
        $this->handler = new ShortCodePostHandler($this->logic);
        $this->renderer = new ShortCodePostRenderer($this->logic);
    }

    // Delegierte Methoden für Handler
    public function handlePairRequest(): bool {
        return $this->handler->handlePairRequest();
    }

    public function handleDeleteRequest(): bool {
        return $this->handler->handleDeleteRequest();
    }

    public function handleInsertShortcodeRequest(): bool {
        return $this->handler->handleInsertShortcodeRequest();
    }

    public function handleAllPairRequest(): bool {
        return $this->handler->handleAllPairRequest();
    }

    public function handlePostRequest(): bool {
        return $this->handler->handlePostRequest();
    }

    public function getMessages(): array {
        return $this->handler->getMessages();
    }

    // Delegierte Methoden für Renderer
    public function renderShortCodePostPairerComponent($short_codes, $posts): string {
        return $this->renderer->renderPairerComponent($short_codes, $posts);
    }

    public function renderShortCodePostPair(): string {
        return $this->renderer->renderPairsList();
    }

    public function renderShortcodeInsertion(): string {
        return $this->renderer->renderShortcodeInsertion();
    }

    // Rückwärtskompatibilität für bestehende Methodennamen
    public function render_short_code_post_pairer_component($short_codes, $posts): string {
        return $this->renderShortCodePostPairerComponent($short_codes, $posts);
    }

    public function render_short_code_post_pair(): string {
        return $this->renderShortCodePostPair();
    }

    public function render_shortcode_insertion(): string {
        return $this->renderShortcodeInsertion();
    }

    public function handle_pair_request(): bool {
        return $this->handlePairRequest();
    }

    public function handle_delete_request(): bool {
        return $this->handleDeleteRequest();
    }

    public function handle_insert_shortcode_request(): bool {
        return $this->handleInsertShortcodeRequest();
    }

    public function handle_all_pair_request(): bool {
        return $this->handleAllPairRequest();
    }

    public function handle_post_request(): bool {
        return $this->handlePostRequest();
    }

    public function get_messages(): array {
        return $this->getMessages();
    }
}