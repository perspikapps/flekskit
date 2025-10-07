<?php

namespace Modules\Reflekt\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

/**
 * Synonym Model
 *
 * @package Modules\Reflekt\Models
 * @description Represents synonym mappings for enhanced task matching
 * 
 * @property int $id
 * @property string $term
 * @property string $synonym
 * @property string $type
 * @property bool $is_active
 * @property int $usage_count
 * @property int|null $created_by
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Synonym extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'reflekt_synonyms';

    /**
     * Type constants
     */
    public const TYPE_VERB = 'verb';
    public const TYPE_OUTCOME = 'outcome';
    public const TYPE_OBJECTIVE = 'objective';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'term',
        'synonym',
        'type',
        'is_active',
        'usage_count',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the user who created this synonym.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Increment the usage count.
     *
     * @return void
     */
    public function incrementUsage(): void
    {
        $this->increment('usage_count');
    }

    /**
     * Get all synonyms for a given term and type.
     *
     * @param string $term
     * @param string $type
     * @return \Illuminate\Support\Collection
     */
    public static function getSynonymsForTerm(string $term, string $type)
    {
        return self::where('term', $term)
            ->where('type', $type)
            ->where('is_active', true)
            ->pluck('synonym');
    }

    /**
     * Get all active synonyms grouped by type.
     *
     * @return array
     */
    public static function getAllActiveGrouped(): array
    {
        $synonyms = self::where('is_active', true)->get();
        
        return [
            'verbs' => $synonyms->where('type', self::TYPE_VERB)->groupBy('term')->toArray(),
            'outcomes' => $synonyms->where('type', self::TYPE_OUTCOME)->groupBy('term')->toArray(),
            'objectives' => $synonyms->where('type', self::TYPE_OBJECTIVE)->groupBy('term')->toArray(),
        ];
    }

    /**
     * Get available types.
     *
     * @return array<string, string>
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_VERB => 'Verb',
            self::TYPE_OUTCOME => 'Outcome',
            self::TYPE_OBJECTIVE => 'Objective',
        ];
    }
}
