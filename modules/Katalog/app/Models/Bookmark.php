<?php

namespace Modules\Katalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Bookmark Model
 *
 * @package Modules\Katalog\Models
 * @description Model for user bookmarks on tasks and programs
 * 
 * @property int $id
 * @property int $user_id
 * @property string $bookmarkable_type
 * @property int $bookmarkable_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Bookmark extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'katalog_bookmarks';
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'bookmarkable_type',
        'bookmarkable_id',
    ];
    
    /**
     * Get the user who created the bookmark.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
    
    /**
     * Get the bookmarked item (Task or Program).
     *
     * @return MorphTo
     */
    public function bookmarkable(): MorphTo
    {
        return $this->morphTo();
    }
}
