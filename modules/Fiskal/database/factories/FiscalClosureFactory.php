<?php

namespace Modules\Fiskal\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\FiscalClosure;

/**
 * @extends Factory<FiscalClosure>
 */
class FiscalClosureFactory extends Factory
{
    protected $model = FiscalClosure::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'country_id' => Country::factory(),
            'period_start' => '2025-01-01',
            'period_end' => '2025-12-31',
            'closed_at' => now(),
        ];
    }

    public function covering(string $start, string $end): static
    {
        return $this->state(fn (): array => ['period_start' => $start, 'period_end' => $end]);
    }
}
