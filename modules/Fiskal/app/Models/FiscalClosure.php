<?php

namespace Modules\Fiskal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Fiskal\Database\Factories\FiscalClosureFactory;
use Modules\Fiskal\Support\FiscalYear;

/**
 * A fiscal period the user has declared closed.
 *
 * @property int $id
 * @property int $user_id
 * @property int $country_id
 * @property string $period_start
 * @property string $period_end
 */
class FiscalClosure extends Model
{
    /** @use HasFactory<FiscalClosureFactory> */
    use HasFactory;

    protected $table = 'fiskal_fiscal_closures';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'country_id',
        'period_start',
        'period_end',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    protected function periodStart(): Attribute
    {
        return Attribute::make(get: fn (?string $value): ?string => $value === null ? null : substr($value, 0, 10));
    }

    protected function periodEnd(): Attribute
    {
        return Attribute::make(get: fn (?string $value): ?string => $value === null ? null : substr($value, 0, 10));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function covers(string $date): bool
    {
        return $date >= $this->period_start && $date <= $this->period_end;
    }

    public function toFiscalYear(): FiscalYear
    {
        return new FiscalYear($this->period_start, $this->period_end);
    }

    /**
     * @param  Builder<FiscalClosure>  $query
     * @return Builder<FiscalClosure>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Closures overlapping the given window, whatever country declared them.
     *
     * @param  Builder<FiscalClosure>  $query
     * @return Builder<FiscalClosure>
     */
    public function scopeOverlapping(Builder $query, string $start, string $end): Builder
    {
        return $query->where('period_start', '<=', $end)->where('period_end', '>=', $start);
    }

    protected static function newFactory(): FiscalClosureFactory
    {
        return FiscalClosureFactory::new();
    }
}
