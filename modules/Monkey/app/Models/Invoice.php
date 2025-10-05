<?php

namespace Modules\Monkey\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Monkey\Enums\InvoiceStatus;
use App\Models\User;

/**
 * Invoice Model
 *
 * @package Modules\Monkey\Models
 * @description Manages invoices between providers and end users
 */
class Invoice extends Model
{
    use HasFactory;

    protected $table = 'monkey_invoices';

    protected $fillable = [
        'provider_id',
        'end_user_id',
        'amount',
        'description',
        'status',
        'expires_at',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'status' => InvoiceStatus::class,
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function endUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'end_user_id');
    }

    public function isPending(): bool
    {
        return $this->status === InvoiceStatus::PENDING;
    }

    public function canBePaid(): bool
    {
        return $this->status->canBePaid() && 
               (!$this->expires_at || $this->expires_at->isFuture());
    }

    public function canBeCancelled(): bool
    {
        return $this->status->canBeCancelled();
    }

    public function markAsPaid(): void
    {
        $this->status = InvoiceStatus::PAID;
        $this->paid_at = now();
        $this->save();
    }

    public function markAsCancelled(): void
    {
        $this->status = InvoiceStatus::CANCELLED;
        $this->save();
    }

    public function markAsExpired(): void
    {
        $this->status = InvoiceStatus::EXPIRED;
        $this->save();
    }
}
