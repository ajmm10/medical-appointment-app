<?php

namespace Database\Factories;

use App\Models\Insurance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Insurance>
 */
class InsuranceFactory extends Factory
{
    protected $model = Insurance::class;

    public function definition(): array
    {
        $company = fake()->unique()->company();
        $code = strtoupper(substr($company, 0, 3)).'-'.fake()->unique()->numerify('###');

        return [
            'name' => $company,
            'code' => $code,
            'discount_rate' => fake()->randomFloat(2, 5, 50),
            'description' => fake()->paragraph(),
            'status' => true,
        ];
    }
}
