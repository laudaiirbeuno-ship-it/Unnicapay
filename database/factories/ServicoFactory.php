<?php

namespace Database\Factories;

use App\Models\Servico;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Servico>
 */
class ServicoFactory extends Factory
{
    protected $model = Servico::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->words(2, true).' (serviço)',
            'description' => fake()->optional(0.6)->sentence(),
            'sku' => fake()->optional(0.4)->bothify('SVC-####'),
            'duracao_estimada_minutos' => fake()->optional(0.7)->randomElement([30, 60, 90, 120]),
            'valor' => fake()->randomFloat(2, 50, 800),
            'status' => Servico::STATUS_ATIVO,
        ];
    }
}
