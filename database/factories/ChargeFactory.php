<?php

namespace Database\Factories;

use App\Models\Charge;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Charge>
 */
class ChargeFactory extends Factory
{
    protected $model = Charge::class;

    public function definition(): array
    {
        $issued = fake()->dateTimeBetween('-3 months', 'now');
        $due = (clone $issued)->modify('+'.fake()->numberBetween(5, 40).' days');

        return [
            'user_id' => User::factory(),
            'client_id' => Client::factory(),
            'amount' => fake()->randomFloat(2, 50, 2000),
            'status' => fake()->randomElement([
                Charge::STATUS_PAGO,
                Charge::STATUS_PENDENTE,
                Charge::STATUS_VENCIDO,
            ]),
            'category' => fake()->randomElement(['Assinatura', 'Serviço avulso', 'Mensalidade']),
            'issued_at' => $issued,
            'due_date' => $due,
            'paid_at' => null,
            'payment_method' => fake()->randomElement(['PIX', 'Cartão', 'Boleto']),
        ];
    }

    public function pago(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => Charge::STATUS_PAGO,
                'paid_at' => $attributes['due_date'] ?? now()->toDateString(),
            ];
        });
    }
}
