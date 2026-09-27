<?php

namespace Modules\Kontext\Enums;

/**
 * How MCP clients must authenticate against a server endpoint.
 */
enum AuthMode: string
{
    case None = 'none';
    case ApiKey = 'api_key';
    case OAuth = 'oauth';
    case ApiKeyOrOAuth = 'api_key_or_oauth';

    public function acceptsApiKey(): bool
    {
        return in_array($this, [self::ApiKey, self::ApiKeyOrOAuth], true);
    }

    public function acceptsOAuth(): bool
    {
        return in_array($this, [self::OAuth, self::ApiKeyOrOAuth], true);
    }

    /**
     * Options for Filament selects, keyed by value.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => str($case->name)->headline()->toString()])
            ->all();
    }
}
