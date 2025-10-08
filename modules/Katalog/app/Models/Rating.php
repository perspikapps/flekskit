<?php

namespace Modules\Katalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Rating Model
 *
 * @package Modules\Katalog\Models
 * @description Model for user ratings on tasks and programs with NPV weighting
 * 
 * @property int $id
 * @property int $user_id
 * @property string $ratable_type
 * @property int $ratable_id
 * @property int $rating 1-5 stars
 * @property string|null $comment
 * @property string|null $context
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Rating extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'katalog_ratings';
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'ratable_type',
        'ratable_id',
        'rating',
        'comment',
        'context',
    ];
    
    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'rating' => 'integer',
    ];
    
    /**
     * Get the user who created the rating.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
    
    /**
     * Get the rated item (Task or Program).
     *
     * @return MorphTo
     */
    public function ratable(): MorphTo
    {
        return $this->morphTo();
    }
}
