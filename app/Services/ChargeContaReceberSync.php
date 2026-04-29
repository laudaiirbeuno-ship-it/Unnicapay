<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Charge;
use App\Models\ContaReceber;
use Illuminate\Support\Str;

final class ChargeContaReceberSync
{
    /**
     * Cria ou atualiza a linha em contas a receber espelhando a cobrança (para listagem em /contas-receber).
     */
    public static function sync(Charge $charge): void
    {
        $charge->loadMissing('client:id,name');

        $clientName = $charge->client !== null
            ? (string) $charge->client->getAttribute('name')
            : 'Cliente';
        $num = str_pad((string) $charge->getKey(), 4, '0', STR_PAD_LEFT);
        $base = 'Cobrança #'.$num.' — '.$clientName;
        $descricao = filled($charge->category)
            ? Str::limit($base.' — '.$charge->category, 255)
            : Str::limit($base, 255);

        $dataPagamento = null;
        if ($charge->status === Charge::STATUS_PAGO && $charge->paid_at !== null) {
            $dataPagamento = $charge->paid_at->copy()->startOfDay();
        }

        ContaReceber::query()->updateOrCreate(
            ['charge_id' => $charge->id],
            [
                'user_id' => $charge->user_id,
                'client_id' => $charge->client_id,
                'descricao' => $descricao,
                'valor' => $charge->amount,
                'data_vencimento' => $charge->due_date,
                'status' => $charge->status,
                'forma_pagamento' => $charge->payment_method,
                'data_pagamento' => $dataPagamento,
            ]
        );
    }
}
