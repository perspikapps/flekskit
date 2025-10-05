<?php

namespace Modules\Adikt\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Impression Model
 *
 * @package Modules\Adikt\Models
 * @description Model for tracking ad impressions
 */
class Impression extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'adikt_impressions';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'token_id',
        'ad_id',
        'domain',
        'viewed_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    /**
     * Get the token that owns the impression.
     */
    public function token(): BelongsTo
    {
        return $this->belongsTo(Token::class);
    }

    /**
     * Get the ad that was displayed.
     */
    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }
}
