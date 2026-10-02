<?php

namespace Modules\Kontext\Actions\Gateway;

/**
 * Substitute `{{ name }}` placeholders with values. Arrays are JSON-encoded,
 * unknown placeholders become empty strings. An optional encoder is applied
 * to every substituted value (e.g. rawurlencode for URLs).
 */
class RenderTemplate
{
    /**
     * @param  array<string, mixed>  $variables
     */
    public function handle(string $template, array $variables, ?callable $encode = null): string
    {
        return preg_replace_callback('/\{\{\s*([A-Za-z0-9_.-]+)\s*\}\}/', function (array $match) use ($variables, $encode) {
            $value = data_get($variables, $match[1]);

            $string = match (true) {
                $value === null => '',
                is_bool($value) => $value ? 'true' : 'false',
                is_scalar($value) => (string) $value,
                default => (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            };

            return $encode ? $encode($string) : $string;
        }, $template) ?? $template;
    }
}
