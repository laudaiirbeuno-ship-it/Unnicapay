<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Plano;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        $tipo = fake()->randomElement([
            Subscription::PLAN_SEMANAL,
            Subscription::PLAN_MENSAL,
            Subscription::PLAN_ANUAL,
        ]);
        $valor = fake()->randomFloat(2, 29, 499);
        $user = User::factory();

        return [
            'user_id' => $user,
            'client_id' => Client::factory()->for($user),
            'plano_id' => Plano::factory()->for($user)->state([
                'tipo' => $tipo,
                'valor' => $valor,
            ]),
            'plan' => $tipo,
            'amount' => $valor,
            'next_charge_date' => fake()->dateTimeBetween('now', '+60 days'),
            'status' => fake()->randomElement([
                Subscription::STATUS_ATIVA,
                Subscription::STATUS_PAUSADA,
                Subscription::STATUS_CANCELADA,
            ]),
            'recurrence_frequency' => Subscription::clientBaseFrequencyFromPlan($tipo),
            'total_cycles' => fake()->numberBetween(1, 36),
            'due_day' => fake()->numberBetween(1, 28),
        ];
    }
}
