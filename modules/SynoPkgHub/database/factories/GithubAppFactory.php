<?php

namespace Modules\SynoPkgHub\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class GithubAppFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\SynoPkgHub\Models\GithubApp::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [];
    }
}
