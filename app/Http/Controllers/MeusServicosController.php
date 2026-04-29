<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsUserServicoListing;
use App\Models\Servico;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MeusServicosController extends Controller
{
    use BuildsUserServicoListing;

    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;

        $base = $this->servicosListagem($uid);

        $totalServicos = (clone $base)->count();
        $servicosAtivos = (clone $base)->where('status', Servico::STATUS_ATIVO)->count();
        $servicosInativos = (clone $base)->where('status', Servico::STATUS_INATIVO)->count();

        $comDuracao = (clone $base)->whereNotNull('duracao_estimada_minutos')->count();
        $comSku = (clone $base)->whereNotNull('sku')->where('sku', '!=', '')->count();
        $sincronizadosRemoto = (clone $base)->whereNotNull('clientbase_product_uuid')->count();

        $valorMedio = (clone $base)->avg('valor');
        $valorMedio = $valorMedio !== null ? (float) $valorMedio : 0.0;

        $duracaoMedia = (clone $base)->avg('duracao_estimada_minutos');
        $duracaoMedia = $duracaoMedia !== null ? (float) $duracaoMedia : 0.0;

        $servicoMaisCaro = (clone $base)->orderByDesc('valor')->orderBy('servicos.id')->first();

        $servicos = (clone $base)
            ->orderByDesc('servicos.created_at')
            ->paginate(15)
            ->withQueryString();

        return view('meus-servicos.index', [
            'totalServicos' => $totalServicos,
            'servicosAtivos' => $servicosAtivos,
            'servicosInativos' => $servicosInativos,
            'comDuracao' => $comDuracao,
            'comSku' => $comSku,
            'sincronizadosRemoto' => $sincronizadosRemoto,
            'valorMedio' => $valorMedio,
            'duracaoMedia' => $duracaoMedia,
            'servicoMaisCaro' => $servicoMaisCaro,
            'servicos' => $servicos,
        ]);
    }
}
