<?php

namespace Modules\Monkey\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class AdminAction extends Model
{
    use HasFactory;

    protected $table = 'monkey_admin_actions';

    protected $fillable = [
        'admin_id', 'action_type', 'target_user_id', 'description',
        'before_state', 'after_state', 'ip_address',
    ];

    protected $casts = [
        'before_state' => 'array',
        'after_state' => 'array',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
