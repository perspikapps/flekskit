<?php

namespace Modules\Monkey\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Monkey\Enums\TransactionType;
use App\Models\User;

/**
 * Token Transaction Model (Immutable)
 *
 * @package Modules\Monkey\Models
 * @description Immutable audit log of all token transactions
 */
class TokenTransaction extends Model
{
    use HasFactory;

    protected $table = 'monkey_token_transactions';

    protected $fillable = [
        'from_user_id',
        'to_user_id',
        'amount',
        'type',
        'description',
        'reference_type',
        'reference_id',
        'checksum',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'type' => TransactionType::class,
    ];

    // Prevent updates and deletes
    public static function boot()
    {
        parent::boot();
        
        static::updating(function () {
            throw new \Exception('Token transactions are immutable and cannot be updated');
        });
        
        static::deleting(function () {
            throw new \Exception('Token transactions are immutable and cannot be deleted');
        });
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /**
     * Generate checksum for integrity verification
     */
    protected static function generateChecksum(array $data): string
    {
        return hash('sha256', json_encode($data) . config('app.key'));
    }

    /**
     * Create immutable transaction with checksum
     */
    public static function createTransaction(array $data): self
    {
        $data['checksum'] = self::generateChecksum($data);
        return self::create($data);
    }
}
