<?php

namespace Database\Factories;

use App\Models\Produto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produto>
 */
class ProdutoFactory extends Factory
{
    protected $model = Produto::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->words(2, true),
            'description' => fake()->optional(0.6)->sentence(),
            'sku' => fake()->optional(0.5)->bothify('SKU-####'),
            'tipo' => fake()->randomElement([
                Produto::TIPO_SEMANAL,
                Produto::TIPO_MENSAL,
                Produto::TIPO_ANUAL,
            ]),
            'valor' => fake()->randomFloat(2, 29, 499),
            'status' => Produto::STATUS_ATIVO,
        ];
    }
}
