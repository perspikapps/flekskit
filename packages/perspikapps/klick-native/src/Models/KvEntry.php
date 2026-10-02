<?php

namespace Perspikapps\KlickNative\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Device-side cache of server responses (mobile surface only).
 *
 * @property string $key
 * @property array<string, mixed>|null $value
 * @property string|null $etag
 * @property Carbon|null $fetched_at
 * @property Carbon|null $expires_at
 */
class KvEntry extends Model
{
    protected $table = 'klick_native_kv';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['key', 'value', 'etag', 'fetched_at', 'expires_at'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'fetched_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public static function read(string $key): mixed
    {
        return static::query()->find($key)?->value['v'] ?? null;
    }

    public static function write(string $key, mixed $value, ?string $etag = null): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => ['v' => $value], 'etag' => $etag, 'fetched_at' => now()]);
    }
}
