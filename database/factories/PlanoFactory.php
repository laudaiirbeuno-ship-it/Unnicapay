<?php

namespace Database\Factories;

use App\Models\Plano;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plano>
 */
class PlanoFactory extends Factory
{
    protected $model = Plano::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->words(2, true),
            'description' => fake()->optional(0.6)->sentence(),
            'sku' => fake()->optional(0.5)->bothify('SKU-####'),
            'tipo' => fake()->randomElement([
                Plano::TIPO_SEMANAL,
                Plano::TIPO_MENSAL,
                Plano::TIPO_ANUAL,
            ]),
            'valor' => fake()->randomFloat(2, 29, 499),
            'status' => Plano::STATUS_ATIVO,
        ];
    }
}
