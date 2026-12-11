<?php
declare(strict_types=1);

/*
 * Application-specific gadget chain.
 * ArtifactEnvelope::__destruct -> string conversion of MetadataToken
 * -> MetadataToken::__toString -> PreviewRenderer::render -> include.
 */
final class ArtifactEnvelope {
    public $metadata;
    public $archiveTag = 'RECOVERED';

    public function __destruct() {
        if ($this->metadata instanceof MetadataToken) {
            // The cast triggers MetadataToken::__toString().
            $rendered = (string)$this->metadata;
            // The archive response stream receives the rendered inspection result.
            // This makes the intended chain observable to the player.
            echo $rendered;
        }
    }
}

final class MetadataToken {
    public $renderer;
    public $label = 'artifact';

    public function __wakeup() {
        // Benign-looking normalization hook; part of the app's own class behavior.
        if (!is_string($this->label)) {
            $this->label = 'artifact';
        }
    }

    public function __toString(): string {
        if (!$this->renderer instanceof PreviewRenderer) {
            return '[invalid metadata token]';
        }
        return $this->renderer->render();
    }
}

final class PreviewRenderer {
    public $source;
    public $mode = 'thumbnail';

    public function render(): string {
        // Intended gadget: archive renderer includes a selected preview source.
        // In normal operation this should be a trusted local renderer template.
        if (!is_string($this->source) || strlen($this->source) > 240) {
            return '[preview unavailable]';
        }
        ob_start();
        include $this->source;
        return (string)ob_get_clean();
    }
}
