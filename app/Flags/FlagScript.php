<?php

namespace App\Flags;

use Illuminate\Support\HtmlString;

/**
 * Renders the inline bootstrap used by the JavaScript helper.
 */
final class FlagScript
{
    public function __construct(private readonly FlagManager $flags) {}

    public function render(): HtmlString
    {
        $payload = collect($this->flags->all())
            ->map(fn (Evaluation $e) => $e->enabled)
            ->all();

        return new HtmlString(
            '<script>window.FEATURE_FLAGS = '.json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_FORCE_OBJECT).';</script>'
        );
    }
}
