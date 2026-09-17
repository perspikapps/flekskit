<?php

namespace Modules\Fiskal\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Fiskal\Models\DayEntry;

/**
 * @extends Factory<DayEntry>
 */
class DayEntryFactory extends Factory
{
    protected $model = DayEntry::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => $this->faker->date(),
            'country_id' => null,
            'is_locked' => false,
            'is_transport' => false,
            'transport_group_id' => null,
        ];
    }

    public function on(string $date): static
    {
        return $this->state(fn (): array => ['date' => $date]);
    }

    public function locked(): static
    {
        return $this->state(fn (): array => ['is_locked' => true]);
    }

    public function transport(): static
    {
        return $this->state(fn (): array => ['is_transport' => true]);
    }
}
