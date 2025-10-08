<?php

namespace Modules\Katalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Completion Model
 *
 * @package Modules\Katalog\Models
 * @description Model for tracking task/program completion times and success rates
 * 
 * @property int $id
 * @property int $user_id
 * @property string $completable_type
 * @property int $completable_id
 * @property int $duration_minutes
 * @property bool $successful
 * @property \Illuminate\Support\Carbon|null $started_at
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Completion extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'katalog_completions';
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'completable_type',
        'completable_id',
        'duration_minutes',
        'successful',
        'started_at',
        'completed_at',
    ];
    
    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'duration_minutes' => 'integer',
        'successful' => 'boolean',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
    
    /**
     * Get the user who completed the item.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
    
    /**
     * Get the completed item (Task or Program).
     *
     * @return MorphTo
     */
    public function completable(): MorphTo
    {
        return $this->morphTo();
    }
}
