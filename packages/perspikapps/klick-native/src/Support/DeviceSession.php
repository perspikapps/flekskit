<?php

namespace Perspikapps\KlickNative\Support;

use Illuminate\Contracts\Session\Session;

/**
 * Local unlock state of the app (mobile surface). It lives in the WebView
 * session only: a cold start or an idle period always asks again.
 */
class DeviceSession
{
    public function __construct(protected Session $session) {}

    public function isUnlocked(): bool
    {
        $last = (int) $this->session->get('klick-native.last_activity', 0);
        $idle = (int) config('klick-native.auth.unlock_idle_seconds', 300);

        return $this->session->get('klick-native.unlocked', false) === true && (now()->getTimestamp() - $last) <= $idle;
    }

    public function unlock(): void
    {
        $this->session->regenerate();
        $this->session->put('klick-native.unlocked', true);
        $this->touch();
    }

    public function lock(): void
    {
        $this->session->forget(['klick-native.unlocked', 'klick-native.last_activity']);
    }

    public function touch(): void
    {
        $this->session->put('klick-native.last_activity', now()->getTimestamp());
    }
}
