<?php

namespace Modules\Kontext\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Kontext\Database\Factories\ToolFactory;
use Modules\Kontext\Enums\ToolHandler;

/**
 * An MCP tool. For built-in servers `handler_type` / `handler_config`
 * describe how to execute it; for container servers the row is a read-only
 * cache of the upstream `tools/list` result (handler `upstream`).
 *
 * @property int $id
 * @property int $server_id
 * @property string $name
 * @property string|null $title
 * @property string|null $description
 * @property array<string, mixed>|null $input_schema
 * @property ToolHandler $handler_type
 * @property array<string, mixed>|null $handler_config
 * @property array<string, mixed>|null $annotations
 * @property bool $is_enabled
 * @property-read McpServer $server
 */
class Tool extends Model
{
    use HasFactory;

    protected $table = 'kontext_tools';

    protected $fillable = [
        'server_id',
        'name',
        'title',
        'description',
        'input_schema',
        'handler_type',
        'handler_config',
        'annotations',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'input_schema' => 'array',
            'handler_type' => ToolHandler::class,
            'handler_config' => 'encrypted:array',
            'annotations' => 'array',
            'is_enabled' => 'boolean',
        ];
    }

    protected static function newFactory(): ToolFactory
    {
        return ToolFactory::new();
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(McpServer::class, 'server_id');
    }

    /**
     * MCP `Tool` definition as returned by tools/list.
     *
     * @return array<string, mixed>
     */
    public function toMcp(): array
    {
        return array_filter([
            'name' => $this->name,
            'title' => $this->title,
            'description' => $this->description,
            'inputSchema' => $this->input_schema ?: ['type' => 'object', 'properties' => new \stdClass],
            'annotations' => $this->annotations ?: null,
        ], fn ($value) => $value !== null);
    }
}
