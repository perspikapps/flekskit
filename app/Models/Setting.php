<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Class Setting
 *
 * Stores global, admin-configurable key/value application settings.
 *
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Setting extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Cache key prefix used for individual setting lookups.
     */
    private const CACHE_KEY_PREFIX = 'setting.';

    /**
     * Get a setting value by key, falling back to the given default when unset.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever(
            self::CACHE_KEY_PREFIX.$key,
            fn () => static::query()->where('key', $key)->value('value') ?? $default
        );
    }

    /**
     * Set a setting value by key, persisting it and refreshing the cache.
     */
    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        Cache::forget(self::CACHE_KEY_PREFIX.$key);
    }
}
