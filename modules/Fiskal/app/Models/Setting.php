<?php

namespace Modules\Fiskal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Fiskal\Enums\PresenceRule;

/**
 * Per-user Fiskal preferences.
 *
 * @property int $user_id
 * @property PresenceRule $presence_rule
 * @property int $estimation_lookback_years
 * @property float $estimation_decay
 * @property int $estimation_k
 */
class Setting extends Model
{
    protected $table = 'fiskal_settings';

    protected $fillable = [
        'user_id',
        'presence_rule',
        'estimation_lookback_years',
        'estimation_decay',
        'estimation_k',
    ];

    protected function casts(): array
    {
        return [
            'presence_rule' => PresenceRule::class,
            'estimation_lookback_years' => 'integer',
            'estimation_decay' => 'float',
            'estimation_k' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The user's settings, falling back to the module defaults on first use.
     */
    public static function forUser(int $userId): self
    {
        return static::firstOrCreate(
            ['user_id' => $userId],
            [
                'presence_rule' => PresenceRule::MidnightPresence,
                'estimation_lookback_years' => config('fiskal.estimation.lookback_years', 3),
                'estimation_decay' => config('fiskal.estimation.decay', 0.7),
                'estimation_k' => config('fiskal.estimation.k', 10),
            ],
        );
    }
}
