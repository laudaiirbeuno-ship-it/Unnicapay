<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Inadimplencia;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inadimplencia>
 */
class InadimplenciaFactory extends Factory
{
    protected $model = Inadimplencia::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'client_id' => Client::factory(),
            'valor_em_atraso' => fake()->randomFloat(2, 50, 5000),
            'dias_em_atraso' => fake()->numberBetween(1, 120),
            'ultima_cobranca_enviada' => fake()->optional(0.7)->dateTimeBetween('-30 days', 'now'),
            'status' => fake()->randomElement([Inadimplencia::STATUS_COBRANDO, Inadimplencia::STATUS_NEGATIVADO]),
        ];
    }
}
