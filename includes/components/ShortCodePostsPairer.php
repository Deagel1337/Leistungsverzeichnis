<?php

namespace Yehor\Leistungsverzeichnis\components;

use Yehor\Leistungsverzeichnis\JsonOptionAndFileStorage;
use Yehor\Leistungsverzeichnis\components\ShortcodePostHandler;
use Yehor\Leistungsverzeichnis\components\ShortcodePostLogic;
use Yehor\Leistungsverzeichnis\components\ShortcodePostRenderer;

class ShortcodePostsPairer {
    private $logic;
    private $handler;
    private $renderer;

    public function __construct(JsonOptionAndFileStorage $json_storage, $posts, $short_codes, $optionName) {
        $this->logic = new ShortcodePostLogic($json_storage, $optionName);
        $this->handler = new ShortcodePostHandler($this->logic);
        $this->renderer = new ShortcodePostRenderer($this->logic);
    }

    public function __call($method, $arguments) {
        // Handler-Methoden
        if (method_exists($this->handler, $method)) {
            return call_user_func_array([$this->handler, $method], $arguments);
        }
        
        // Renderer-Methoden
        if (method_exists($this->renderer, $method)) {
            return call_user_func_array([$this->renderer, $method], $arguments);
        }
        
        // Fehler werfen wenn Methode nicht gefunden
        throw new \BadMethodCallException(
            "Method '$method' not found in " . __CLASS__ . ", handler, or renderer"
        );
    }
}