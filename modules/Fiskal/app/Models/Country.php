<?php

namespace Modules\Fiskal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Fiskal\Database\Factories\CountryFactory;
use Modules\Fiskal\Support\FiscalYear;

/**
 * A country the user splits their year between.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $iso_code
 * @property string $color
 * @property int $sort_order
 * @property int $fiscal_year_start_month
 * @property int $fiscal_year_start_day
 * @property int|null $max_days_per_fiscal_year
 */
class Country extends Model
{
    /** @use HasFactory<CountryFactory> */
    use HasFactory;

    protected $table = 'fiskal_countries';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'name',
        'iso_code',
        'color',
        'sort_order',
        'fiscal_year_start_month',
        'fiscal_year_start_day',
        'max_days_per_fiscal_year',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'fiscal_year_start_month' => 'integer',
            'fiscal_year_start_day' => 'integer',
            'max_days_per_fiscal_year' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dayEntries(): HasMany
    {
        return $this->hasMany(DayEntry::class);
    }

    public function closures(): HasMany
    {
        return $this->hasMany(FiscalClosure::class);
    }

    /**
     * @param  Builder<Country>  $query
     * @return Builder<Country>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<Country>  $query
     * @return Builder<Country>
     */
    public function scopeCapped(Builder $query): Builder
    {
        return $query->whereNotNull('max_days_per_fiscal_year');
    }

    public function hasMaximum(): bool
    {
        return $this->max_days_per_fiscal_year !== null;
    }

    public function fiscalYearContaining(string $date): FiscalYear
    {
        return FiscalYear::containing($date, $this->fiscal_year_start_month, $this->fiscal_year_start_day);
    }

    public function currentFiscalYear(?string $today = null): FiscalYear
    {
        return $this->fiscalYearContaining($today ?? today()->toDateString());
    }

    public function nextFiscalYear(FiscalYear $year): FiscalYear
    {
        return $year->next($this->fiscal_year_start_month, $this->fiscal_year_start_day);
    }

    protected static function newFactory(): CountryFactory
    {
        return CountryFactory::new();
    }
}
