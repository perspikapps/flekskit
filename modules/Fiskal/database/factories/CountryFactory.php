<?php

namespace Modules\Fiskal\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Fiskal\Models\Country;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    protected $model = Country::class;

    /**
     * Colours are drawn from a vivid palette: a grey country would be
     * indistinguishable from an undefined day.
     */
    public function definition(): array
    {
        static $sortOrder = 0;

        return [
            'user_id' => User::factory(),
            'name' => $this->faker->country(),
            'iso_code' => strtoupper($this->faker->unique()->lexify('??')),
            'color' => $this->faker->unique()->randomElement([
                '#2563EB', '#16A34A', '#DC2626', '#D97706', '#7C3AED',
                '#0891B2', '#DB2777', '#65A30D', '#EA580C', '#4F46E5',
            ]),
            'sort_order' => $sortOrder++,
            'fiscal_year_start_month' => 1,
            'fiscal_year_start_day' => 1,
            'max_days_per_fiscal_year' => null,
        ];
    }

    public function cappedAt(int $days): static
    {
        return $this->state(fn (): array => ['max_days_per_fiscal_year' => $days]);
    }

    public function fiscalYearStarting(int $day, int $month): static
    {
        return $this->state(fn (): array => [
            'fiscal_year_start_day' => $day,
            'fiscal_year_start_month' => $month,
        ]);
    }
}
