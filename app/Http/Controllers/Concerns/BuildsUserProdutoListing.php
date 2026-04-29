<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Produto;
use Illuminate\Database\Eloquent\Builder;

trait BuildsUserProdutoListing
{
    /**
     * @return Builder<Produto>
     */
    protected function produtosListagem(int $userId): Builder
    {
        return Produto::query()->where('user_id', $userId);
    }
}
