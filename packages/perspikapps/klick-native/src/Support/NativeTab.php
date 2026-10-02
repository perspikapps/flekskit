<?php

namespace Perspikapps\KlickNative\Support;

use Perspikapps\KlickNative\Enums\TabKind;

/**
 * An entry of the app shell's tab bar.
 */
final readonly class NativeTab
{
    public function __construct(
        public string $key,
        public string $label,
        public string $icon,
        public string $route,
        public TabKind $kind = TabKind::WebView,
        public ?string $badge = null,
    ) {}

    public static function native(string $key, string $label, string $icon, string $route): self
    {
        return new self($key, $label, $icon, $route, TabKind::Native);
    }

    public static function webview(string $key, string $label, string $icon, string $route): self
    {
        return new self($key, $label, $icon, $route, TabKind::WebView);
    }

    /**
     * @return array{key: string, label: string, icon: string, route: string, url: string, kind: string, badge: ?string}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => __($this->label),
            'icon' => $this->icon,
            'route' => $this->route,
            'url' => route($this->route),
            'kind' => $this->kind->value,
            'badge' => $this->badge,
        ];
    }
}
