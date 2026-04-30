<?php

namespace Modules\SynoPkgHub\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\Firmware;

/**
 * FirmwareFactory
 *
 * Factory for generating Firmware model instances for testing.
 *
 * @extends Factory<Firmware>
 */
class FirmwareFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Firmware>
     */
    protected $model = Firmware::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'version' => $this->faker->numerify('#.#.#'),
            'build' => $this->faker->unique()->numberBetween(1000, 99999),
            'type' => 'broadwell',
        ];
    }
}
