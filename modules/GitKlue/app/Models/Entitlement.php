<?php

/**
 * Entitlement model
 *
 * @description The lifetime tier a GitKlue user holds. A user without a row is
 *              on the free tier.
 */

namespace Modules\GitKlue\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\GitKlue\Database\Factories\EntitlementFactory;
use Modules\GitKlue\Enums\Tier;

class Entitlement extends Model
{
    /** @use HasFactory<EntitlementFactory> */
    use HasFactory;

    /**
     * Table name with module prefix.
     *
     * @var string
     */
    protected $table = 'gitklue_entitlements';

    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'tier',
        'granted_at',
        'paddle_transaction_id',
    ];

    /**
     * Attribute casting.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tier' => Tier::class,
            'granted_at' => 'datetime',
        ];
    }

    /**
     * The user holding this entitlement.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Resolve the factory for this model.
     */
    protected static function newFactory(): EntitlementFactory
    {
        return EntitlementFactory::new();
    }
}
