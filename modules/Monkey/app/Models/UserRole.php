<?php

namespace Modules\Monkey\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Monkey\Enums\UserRole as UserRoleEnum;
use App\Models\User;

/**
 * User Role Model
 *
 * @package Modules\Monkey\Models
 * @description Manages user roles in the token banking system
 *
 * @property int $id
 * @property int $user_id
 * @property UserRoleEnum $role
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read User $user
 */
class UserRole extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'monkey_user_roles';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'role',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'role' => UserRoleEnum::class,
    ];

    /**
     * Get the user that owns the role.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if user can initiate transfers
     */
    public function canInitiateTransfers(): bool
    {
        return $this->role->canInitiateTransfers();
    }

    /**
     * Check if user can receive direct payments
     */
    public function canReceiveDirectPayments(): bool
    {
        return $this->role->canReceiveDirectPayments();
    }
}
