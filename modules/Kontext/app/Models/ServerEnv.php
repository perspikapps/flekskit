<?php

namespace Modules\Kontext\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An environment variable injected into a container server. Always encrypted at rest.
 *
 * @property int $id
 * @property int $server_id
 * @property string $key
 * @property string|null $value
 * @property bool $is_secret
 */
class ServerEnv extends Model
{
    protected $table = 'kontext_server_env';

    protected $fillable = [
        'server_id',
        'key',
        'value',
        'is_secret',
    ];

    protected $hidden = ['value'];

    protected function casts(): array
    {
        return [
            'value' => 'encrypted',
            'is_secret' => 'boolean',
        ];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(McpServer::class, 'server_id');
    }
}
