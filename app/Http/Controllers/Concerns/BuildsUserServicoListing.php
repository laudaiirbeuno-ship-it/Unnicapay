<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Servico;
use Illuminate\Database\Eloquent\Builder;

trait BuildsUserServicoListing
{
    /**
     * @return Builder<Servico>
     */
    protected function servicosListagem(int $userId): Builder
    {
        return Servico::query()->where('user_id', $userId);
    }
}
