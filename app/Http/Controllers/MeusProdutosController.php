<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsUserProdutoListing;
use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MeusProdutosController extends Controller
{
    use BuildsUserProdutoListing;

    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;

        $base = $this->produtosListagem($uid);

        $totalProdutos = (clone $base)->count();
        $produtosAtivos = (clone $base)->where('status', Produto::STATUS_ATIVO)->count();
        $produtosInativos = (clone $base)->where('status', Produto::STATUS_INATIVO)->count();

        $comSku = (clone $base)->whereNotNull('sku')->where('sku', '!=', '')->count();
        $sincronizadosRemoto = (clone $base)->whereNotNull('clientbase_product_uuid')->count();
        $comDescricao = (clone $base)->whereNotNull('description')
            ->whereRaw('trim(description) != ?', [''])
            ->count();

        $valorMedio = (clone $base)->avg('valor');
        $valorMedio = $valorMedio !== null ? (float) $valorMedio : 0.0;

        $produtoMaisCaro = (clone $base)->orderByDesc('valor')->orderBy('produtos.id')->first();

        $produtos = (clone $base)
            ->orderByDesc('produtos.created_at')
            ->paginate(15)
            ->withQueryString();

        return view('meus-produtos.index', [
            'totalProdutos' => $totalProdutos,
            'produtosAtivos' => $produtosAtivos,
            'produtosInativos' => $produtosInativos,
            'comSku' => $comSku,
            'sincronizadosRemoto' => $sincronizadosRemoto,
            'comDescricao' => $comDescricao,
            'valorMedio' => $valorMedio,
            'produtoMaisCaro' => $produtoMaisCaro,
            'produtos' => $produtos,
        ]);
    }
}
