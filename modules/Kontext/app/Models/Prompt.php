<?php

namespace Modules\Kontext\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Kontext\Database\Factories\PromptFactory;

/**
 * An MCP prompt template. `arguments` is a list of
 * `{name, description, required}` entries; `template` uses {{name}} placeholders.
 *
 * @property int $id
 * @property int $server_id
 * @property string $name
 * @property string|null $description
 * @property array<int, array<string, mixed>>|null $arguments
 * @property string|null $template
 * @property bool $is_upstream
 */
class Prompt extends Model
{
    use HasFactory;

    protected $table = 'kontext_prompts';

    protected $fillable = [
        'server_id',
        'name',
        'description',
        'arguments',
        'template',
        'is_upstream',
    ];

    protected function casts(): array
    {
        return [
            'arguments' => 'array',
            'is_upstream' => 'boolean',
        ];
    }

    protected static function newFactory(): PromptFactory
    {
        return PromptFactory::new();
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
            'name' => $this->name,
            'description' => $this->description,
            'arguments' => array_values(array_map(fn (array $argument) => array_filter([
                'name' => $argument['name'] ?? null,
                'description' => $argument['description'] ?? null,
                'required' => (bool) ($argument['required'] ?? false),
            ], fn ($value) => $value !== null), $this->arguments ?? [])),
        ], fn ($value) => $value !== null);
    }
}
