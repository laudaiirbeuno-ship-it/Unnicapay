<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'cnpj' => null,
            'address' => null,
            'city' => null,
            'state' => null,
            'logo_path' => null,
            'contrato_social_path' => null,
            'faturamento' => null,
        ];
    }
}
