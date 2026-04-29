<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsUserPlanoListing;
use App\Models\Plano;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MeusPlanosController extends Controller
{
    use BuildsUserPlanoListing;

    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;

        $base = Plano::query()->where('user_id', $uid);

        $totalPlanos = (clone $base)->count();
        $planosAtivos = (clone $base)->where('status', Plano::STATUS_ATIVO)->count();

        $subsBase = Subscription::query()
            ->where('user_id', $uid)
            ->whereNotNull('plano_id');

        $assinaturasAtivas = (clone $subsBase)->where('status', Subscription::STATUS_ATIVA)->count();
        $assinaturasComPlano = (clone $subsBase)->count();
        $assinaturasPausadas = (clone $subsBase)->where('status', Subscription::STATUS_PAUSADA)->count();

        $subsAtivas = (clone $subsBase)->where('status', Subscription::STATUS_ATIVA)->get();
        $receitaMrr = $subsAtivas->sum(fn (Subscription $s) => $s->monthlyNormalizedAmount());

        $planoMaisVendido = $this->planosComContagemClientes($uid)
            ->orderByDesc('clientes_count')
            ->orderBy('planos.id')
            ->first();

        $planos = $this->planosComContagemClientes($uid)
            ->orderByDesc('planos.created_at')
            ->paginate(15)
            ->withQueryString();

        return view('meus-planos.index', [
            'totalPlanos' => $totalPlanos,
            'planosAtivos' => $planosAtivos,
            'assinaturasAtivas' => $assinaturasAtivas,
            'assinaturasComPlano' => $assinaturasComPlano,
            'assinaturasPausadas' => $assinaturasPausadas,
            'receitaMrr' => $receitaMrr,
            'planoMaisVendido' => $planoMaisVendido,
            'planos' => $planos,
        ]);
    }
}
