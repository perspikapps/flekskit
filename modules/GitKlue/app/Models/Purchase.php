<?php

/**
 * Purchase model
 *
 * @description A completed Paddle transaction and what it unlocked - either an
 *              extra repository slot or a lifetime tier.
 */

namespace Modules\GitKlue\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\GitKlue\Database\Factories\PurchaseFactory;

class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;

    /**
     * Table name with module prefix.
     *
     * @var string
     */
    protected $table = 'gitklue_purchases';

    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'repo_id',
        'paddle_transaction_id',
        'product',
        'amount_cents',
        'currency',
        'status',
        'payload',
    ];

    /**
     * Attribute casting.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'payload' => 'array',
        ];
    }

    /**
     * The buyer.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The repository this purchase unlocked, when it was a repository slot.
     *
     * @return BelongsTo<Repo, $this>
     */
    public function repo(): BelongsTo
    {
        return $this->belongsTo(Repo::class, 'repo_id');
    }

    /**
     * Resolve the factory for this model.
     */
    protected static function newFactory(): PurchaseFactory
    {
        return PurchaseFactory::new();
    }
}
