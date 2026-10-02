<?php

namespace Modules\Fiskal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Fiskal\Database\Factories\DayEntryFactory;

/**
 * What the user recorded for one calendar day.
 *
 * `date` stays a plain YYYY-MM-DD string end to end. It is deliberately not
 * cast to a date object: the presence rule is about a calendar label, and
 * turning it into an instant is exactly how a day slips into its neighbour
 * when a timezone changes.
 *
 * @property int $id
 * @property int $user_id
 * @property string $date
 * @property int|null $country_id
 * @property bool $is_locked
 * @property bool $is_transport
 * @property string|null $transport_group_id
 */
class DayEntry extends Model
{
    /** @use HasFactory<DayEntryFactory> */
    use HasFactory;

    protected $table = 'fiskal_day_entries';

    protected $fillable = [
        'user_id',
        'date',
        'country_id',
        'is_locked',
        'is_transport',
        'transport_group_id',
    ];

    protected function casts(): array
    {
        return [
            'country_id' => 'integer',
            'is_locked' => 'boolean',
            'is_transport' => 'boolean',
        ];
    }

    /**
     * Normalise whatever the driver hands back (or the caller passes in) to a
     * bare calendar date.
     */
    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value === null ? null : substr($value, 0, 10),
            set: fn (mixed $value): ?string => match (true) {
                $value === null => null,
                is_string($value) => substr($value, 0, 10),
                default => $value->format('Y-m-d'),
            },
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * The entry for one user's day, existing or newly made.
     *
     * The flag defaults are set explicitly rather than left to the column
     * defaults: those only apply once a row is inserted, so a brand-new
     * instance would otherwise report null for is_locked and is_transport and
     * make a caller reading them believe something untrue about the day.
     */
    public static function findOrNewFor(int $userId, string $date): self
    {
        return static::query()->firstOrNew(
            ['user_id' => $userId, 'date' => $date],
            ['is_locked' => false, 'is_transport' => false, 'country_id' => null],
        );
    }

    /**
     * A day with no country is Grey: it counts for nobody.
     */
    public function isGrey(): bool
    {
        return $this->country_id === null;
    }

    /**
     * @param  Builder<DayEntry>  $query
     * @return Builder<DayEntry>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * @param  Builder<DayEntry>  $query
     * @return Builder<DayEntry>
     */
    public function scopeBetweenDates(Builder $query, string $start, string $end): Builder
    {
        return $query->whereBetween('date', [$start, $end]);
    }

    /**
     * @param  Builder<DayEntry>  $query
     * @return Builder<DayEntry>
     */
    public function scopeAssigned(Builder $query): Builder
    {
        return $query->whereNotNull('country_id');
    }

    protected static function newFactory(): DayEntryFactory
    {
        return DayEntryFactory::new();
    }
}
