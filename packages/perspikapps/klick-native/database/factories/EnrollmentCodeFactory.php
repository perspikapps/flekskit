<?php

namespace Perspikapps\KlickNative\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Perspikapps\KlickNative\Models\EnrollmentCode;

/**
 * @extends Factory<EnrollmentCode>
 */
class EnrollmentCodeFactory extends Factory
{
    protected $model = EnrollmentCode::class;

    public function definition(): array
    {
        $code = strtoupper($this->faker->bothify('??##??##??'));

        return [
            'code_hash' => EnrollmentCode::hashCode($code),
            'code_hint' => substr($code, -4),
            'subject_type' => (new User)->getMorphClass(),
            'subject_id' => User::factory(),
            'abilities' => ['native:test'],
            'expires_at' => now()->addDay(),
        ];
    }
}
