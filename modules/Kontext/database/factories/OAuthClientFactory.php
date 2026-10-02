<?php

namespace Modules\Kontext\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Kontext\Models\OAuthClient;

/**
 * @extends Factory<OAuthClient>
 */
class OAuthClientFactory extends Factory
{
    protected $model = OAuthClient::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Str::uuid()->toString(),
            'name' => $this->faker->company(),
            'redirect_uris' => ['http://127.0.0.1:33418/callback'],
            'secret_hash' => null,
        ];
    }
}
