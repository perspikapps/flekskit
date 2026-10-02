<?php

namespace Modules\Kontext\Support;

/**
 * Parses `text/event-stream` bodies into the JSON messages of their `data:` fields.
 */
class SseParser
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function messages(string $body): array
    {
        $messages = [];

        foreach (preg_split("/\r?\n\r?\n/", $body) as $event) {
            $data = collect(preg_split("/\r?\n/", $event))
                ->filter(fn (string $line) => str_starts_with($line, 'data:'))
                ->map(fn (string $line) => ltrim(substr($line, 5)))
                ->implode("\n");

            if ($data === '') {
                continue;
            }

            $decoded = json_decode($data, true);

            if (is_array($decoded)) {
                array_push($messages, ...(array_is_list($decoded) ? $decoded : [$decoded]));
            }
        }

        return $messages;
    }
}
