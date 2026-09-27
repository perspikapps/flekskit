<?php

namespace Modules\Kontext\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Kontext\Database\Factories\RequestLogFactory;
use Modules\Kontext\Enums\RequestStatus;

/**
 * One metered JSON-RPC message handled by the gateway.
 *
 * @property int $id
 * @property int $server_id
 * @property int|null $api_key_id
 * @property int|null $oauth_token_id
 * @property string $method
 * @property string|null $target
 * @property RequestStatus $status
 * @property int|null $error_code
 * @property int $duration_ms
 * @property string|null $ip
 * @property Carbon $created_at
 */
class RequestLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'kontext_request_logs';

    protected $fillable = [
        'server_id',
        'api_key_id',
        'oauth_token_id',
        'method',
        'target',
        'status',
        'error_code',
        'duration_ms',
        'ip',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'error_code' => 'integer',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function newFactory(): RequestLogFactory
    {
        return RequestLogFactory::new();
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(McpServer::class, 'server_id');
    }

    public function apiKey(): BelongsTo
    {
        return $this->belongsTo(ApiKey::class);
    }
}
