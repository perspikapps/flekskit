<?php

namespace Modules\Monkey\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Monkey\Enums\SubscriptionStatus;
use App\Models\User;

class Subscription extends Model
{
    use HasFactory;

    protected $table = 'monkey_subscriptions';

    protected $fillable = [
        'user_id', 'package_name', 'amount', 'status',
        'last_payment_at', 'next_payment_at', 'cancelled_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'status' => SubscriptionStatus::class,
        'last_payment_at' => 'datetime',
        'next_payment_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(SubscriptionAttempt::class);
    }
}
