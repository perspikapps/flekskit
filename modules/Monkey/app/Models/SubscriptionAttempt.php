<?php

namespace Modules\Monkey\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionAttempt extends Model
{
    use HasFactory;

    protected $table = 'monkey_subscription_attempts';

    protected $fillable = [
        'subscription_id', 'attempt_number', 'amount', 'status', 'failure_reason', 'attempted_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'attempted_at' => 'datetime',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
