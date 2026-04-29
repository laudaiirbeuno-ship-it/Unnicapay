<?php

namespace Database\Seeders;

use App\Models\Charge;
use App\Models\Client;
use App\Models\Inadimplencia;
use App\Models\Plano;
use App\Models\Produto;
use App\Models\Relatorio;
use App\Models\Saque;
use App\Models\Subscription;
use App\Models\Transacao;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoFinancialSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPERADMIN_EMAIL', 'superadmin@unnicapay.local');
        $user = User::query()->where('email', $email)->first() ?? User::query()->first();
        if ($user === null) {
            return;
        }

        if (Client::query()->where('user_id', $user->id)->exists()) {
            return;
        }

        $ana = Client::query()->create([
            'user_id' => $user->id,
            'name' => 'Ana Souza',
            'email' => 'ana@example.com',
            'phone' => '(11) 98888-1001',
            'document' => '123.456.789-01',
            'street' => 'Av. Paulista',
            'number' => '1000',
            'complement' => 'Sala 42',
            'neighborhood' => 'Bela Vista',
            'city' => 'São Paulo',
            'state' => 'SP',
            'zip_code' => '01310-100',
        ]);
        $carlos = Client::query()->create([
            'user_id' => $user->id,
            'name' => 'Carlos Lima',
            'email' => 'carlos@example.com',
            'phone' => '(21) 97777-2002',
            'document' => '12.345.678/0001-90',
            'street' => 'Rua do Ouvidor',
            'number' => '50',
            'complement' => null,
            'neighborhood' => 'Centro',
            'city' => 'Rio de Janeiro',
            'state' => 'RJ',
            'zip_code' => '20040-030',
        ]);
        $maria = Client::query()->create([
            'user_id' => $user->id,
            'name' => 'Maria Alves',
            'email' => 'maria@example.com',
            'phone' => '(31) 96666-3003',
            'document' => '987.654.321-00',
            'street' => 'Av. Afonso Pena',
            'number' => '1500',
            'complement' => 'Bloco B',
            'neighborhood' => 'Centro',
            'city' => 'Belo Horizonte',
            'state' => 'MG',
            'zip_code' => '30130-007',
        ]);

        Charge::query()->create([
            'user_id' => $user->id,
            'client_id' => $ana->id,
            'amount' => 199.90,
            'status' => Charge::STATUS_PAGO,
            'category' => 'Assinatura',
            'issued_at' => '2026-04-01',
            'due_date' => '2026-04-08',
            'paid_at' => '2026-04-07',
            'payment_method' => 'PIX',
        ]);
        Charge::query()->create([
            'user_id' => $user->id,
            'client_id' => $carlos->id,
            'amount' => 89.90,
            'status' => Charge::STATUS_PENDENTE,
            'category' => 'Serviço avulso',
            'issued_at' => '2026-04-05',
            'due_date' => '2026-04-10',
            'payment_method' => 'Cartão',
        ]);
        Charge::query()->create([
            'user_id' => $user->id,
            'client_id' => $maria->id,
            'amount' => 320.00,
            'status' => Charge::STATUS_VENCIDO,
            'category' => 'Mensalidade',
            'issued_at' => '2026-03-20',
            'due_date' => '2026-04-03',
            'payment_method' => 'Boleto',
        ]);

        $planoMensal = Plano::query()->create([
            'user_id' => $user->id,
            'nome' => 'Plano Mensal Demo',
            'tipo' => Plano::TIPO_MENSAL,
            'valor' => 199.90,
            'status' => Plano::STATUS_ATIVO,
        ]);
        $planoSemanal = Plano::query()->create([
            'user_id' => $user->id,
            'nome' => 'Plano Semanal Demo',
            'tipo' => Plano::TIPO_SEMANAL,
            'valor' => 49.90,
            'status' => Plano::STATUS_ATIVO,
        ]);
        $planoAnual = Plano::query()->create([
            'user_id' => $user->id,
            'nome' => 'Plano Anual Demo',
            'tipo' => Plano::TIPO_ANUAL,
            'valor' => 2400.00,
            'status' => Plano::STATUS_ATIVO,
        ]);

        foreach ([$planoMensal, $planoSemanal, $planoAnual] as $pl) {
            Produto::query()->firstOrCreate(
                ['user_id' => $user->id, 'nome' => $pl->nome],
                [
                    'description' => $pl->description,
                    'sku' => $pl->sku,
                    'tipo' => $pl->tipo,
                    'valor' => $pl->valor,
                    'status' => $pl->status,
                    'clientbase_product_uuid' => $pl->clientbase_product_uuid,
                ]
            );
        }

        Subscription::query()->create([
            'user_id' => $user->id,
            'client_id' => $ana->id,
            'plano_id' => $planoMensal->id,
            'plan' => Subscription::PLAN_MENSAL,
            'amount' => 199.90,
            'next_charge_date' => now()->addMonth()->toDateString(),
            'status' => Subscription::STATUS_ATIVA,
        ]);
        Subscription::query()->create([
            'user_id' => $user->id,
            'client_id' => $carlos->id,
            'plano_id' => $planoSemanal->id,
            'plan' => Subscription::PLAN_SEMANAL,
            'amount' => 49.90,
            'next_charge_date' => now()->addWeek()->toDateString(),
            'status' => Subscription::STATUS_PAUSADA,
        ]);
        Subscription::query()->create([
            'user_id' => $user->id,
            'client_id' => $maria->id,
            'plano_id' => $planoAnual->id,
            'plan' => Subscription::PLAN_ANUAL,
            'amount' => 2400.00,
            'next_charge_date' => '2026-05-01',
            'status' => Subscription::STATUS_CANCELADA,
        ]);

        Inadimplencia::query()->create([
            'user_id' => $user->id,
            'client_id' => $maria->id,
            'valor_em_atraso' => 320.00,
            'dias_em_atraso' => 18,
            'ultima_cobranca_enviada' => now()->subDays(5)->toDateString(),
            'status' => Inadimplencia::STATUS_COBRANDO,
        ]);

        Relatorio::query()->create([
            'user_id' => $user->id,
            'tipo_relatorio' => 'Mensal consolidado',
            'periodo_inicio' => now()->startOfMonth()->toDateString(),
            'periodo_fim' => now()->endOfMonth()->toDateString(),
            'receita_total' => 199.90,
            'total_clientes' => 3,
            'taxa_inadimplencia' => 33.33,
        ]);

        $saqueConcluido = Saque::query()->create([
            'user_id' => $user->id,
            'valor' => 150.00,
            'destino' => 'PIX demo: 000.000.000-00',
            'status' => Saque::STATUS_CONCLUIDO,
            'solicitado_em' => now()->subDays(8),
            'concluido_em' => now()->subDays(7),
        ]);

        Transacao::query()->create([
            'user_id' => $user->id,
            'saque_id' => $saqueConcluido->id,
            'tipo' => Transacao::TIPO_SAIDA,
            'categoria' => Transacao::CAT_SAQUE,
            'descricao' => 'Saque concluído #'.str_pad((string) $saqueConcluido->id, 4, '0', STR_PAD_LEFT),
            'valor' => 150.00,
            'status' => Transacao::STATUS_CONCLUIDA,
            'ocorrido_em' => now()->subDays(7),
        ]);

        Transacao::query()->create([
            'user_id' => $user->id,
            'saque_id' => null,
            'tipo' => Transacao::TIPO_ENTRADA,
            'categoria' => Transacao::CAT_COBRANCA,
            'descricao' => 'Recebimento — cobrança cliente Ana Souza',
            'valor' => 199.90,
            'status' => Transacao::STATUS_CONCLUIDA,
            'ocorrido_em' => now()->subDays(3),
        ]);

        Transacao::query()->create([
            'user_id' => $user->id,
            'saque_id' => null,
            'tipo' => Transacao::TIPO_ENTRADA,
            'categoria' => Transacao::CAT_ASSINATURA,
            'descricao' => 'Assinatura — plano mensal',
            'valor' => 199.90,
            'status' => Transacao::STATUS_CONCLUIDA,
            'ocorrido_em' => now()->subDay(),
        ]);

        $saquePendente = Saque::query()->create([
            'user_id' => $user->id,
            'valor' => 80.00,
            'destino' => 'PIX: aguardando validação (demo)',
            'status' => Saque::STATUS_SOLICITADO,
            'solicitado_em' => now()->subHours(2),
            'concluido_em' => null,
        ]);

        Transacao::query()->create([
            'user_id' => $user->id,
            'saque_id' => $saquePendente->id,
            'tipo' => Transacao::TIPO_SAIDA,
            'categoria' => Transacao::CAT_SAQUE,
            'descricao' => 'Saque solicitado #'.str_pad((string) $saquePendente->id, 4, '0', STR_PAD_LEFT),
            'valor' => 80.00,
            'status' => Transacao::STATUS_PENDENTE,
            'ocorrido_em' => now()->subHours(2),
        ]);
    }
}
