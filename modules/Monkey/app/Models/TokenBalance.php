<?php

namespace Modules\Monkey\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

/**
 * Token Balance Model
 *
 * @package Modules\Monkey\Models
 * @description Tracks token balances for users
 *
 * @property int $id
 * @property int $user_id
 * @property float $balance
 * @property \Illuminate\Support\Carbon|null $last_transaction_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read User $user
 */
class TokenBalance extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'monkey_token_balances';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'balance',
        'last_transaction_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'balance' => 'decimal:2',
        'last_transaction_at' => 'datetime',
    ];

    /**
     * Get the user that owns the balance.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Add tokens to balance
     */
    public function addTokens(float $amount): void
    {
        $this->balance += $amount;
        $this->last_transaction_at = now();
        $this->save();
    }

    /**
     * Deduct tokens from balance
     *
     * @throws \Exception If insufficient balance
     */
    public function deductTokens(float $amount): void
    {
        if ($this->balance < $amount) {
            throw new \Exception('Insufficient token balance');
        }

        $this->balance -= $amount;
        $this->last_transaction_at = now();
        $this->save();
    }

    /**
     * Check if balance has been inactive for specified days
     */
    public function isInactiveFor(int $days): bool
    {
        if (!$this->last_transaction_at) {
            return true;
        }

        return $this->last_transaction_at->addDays($days)->isPast();
    }
}
