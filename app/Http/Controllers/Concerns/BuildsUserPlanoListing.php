<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Plano;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;

trait BuildsUserPlanoListing
{
    /**
     * @return Builder<Plano>
     */
    protected function planosComContagemClientes(int $userId): Builder
    {
        return Plano::query()
            ->where('user_id', $userId)
            ->select('planos.*')
            ->selectRaw(
                '(select count(distinct s.client_id) from subscriptions s where s.plano_id = planos.id and s.status = ?) as clientes_count',
                [Subscription::STATUS_ATIVA]
            );
    }
}
