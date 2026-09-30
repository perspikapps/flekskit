<?php

namespace Perspikapps\KlickNative\Native;

use Illuminate\Support\Facades\Route;
use Native\Mobile\Edge\Contracts\NativeRouteFallback;

/**
 * Answers native screen routes reached without a native runtime by
 * rendering the web equivalent declared with NativeRoute::screen().
 */
class NativeScreenFallback implements NativeRouteFallback
{
    /** @var array<class-string, string|null> */
    protected static array $map = [];

    public static function map(string $component, ?string $web): void
    {
        static::$map[$component] = $web;
    }

    /**
     * The web equivalent declared for a native component, if any.
     */
    public static function webFor(string $component): ?string
    {
        return static::$map[$component] ?? null;
    }

    public function handle(string $componentClass)
    {
        $web = static::webFor($componentClass);

        if ($web !== null && Route::has($web)) {
            return redirect()->route($web);
        }

        if ($web !== null && view()->exists($web)) {
            return view($web);
        }

        return response()->view('klick-native::screens.native-only', [
            'component' => class_basename($componentClass),
        ]);
    }
}
