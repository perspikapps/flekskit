<?php

namespace Modules\Kontext\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Kontext\Database\Factories\McpResourceFactory;

/**
 * A static MCP resource served by a built-in server (or cached from an upstream).
 *
 * @property int $id
 * @property int $server_id
 * @property string $uri
 * @property string $name
 * @property string|null $description
 * @property string $mime_type
 * @property string|null $content
 * @property bool $is_upstream
 */
class McpResource extends Model
{
    use HasFactory;

    protected $table = 'kontext_resources';

    protected $fillable = [
        'server_id',
        'uri',
        'name',
        'description',
        'mime_type',
        'content',
        'is_upstream',
    ];

    protected function casts(): array
    {
        return ['is_upstream' => 'boolean'];
    }

    protected static function newFactory(): McpResourceFactory
    {
        return McpResourceFactory::new();
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(McpServer::class, 'server_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toMcp(): array
    {
        return array_filter([
            'uri' => $this->uri,
            'name' => $this->name,
            'description' => $this->description,
            'mimeType' => $this->mime_type,
        ], fn ($value) => $value !== null);
    }
}
