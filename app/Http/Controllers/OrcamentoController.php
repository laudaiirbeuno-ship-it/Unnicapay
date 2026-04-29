<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrcamentoRequest;
use App\Http\Requests\UpdateOrcamentoRequest;
use App\Models\Client;
use App\Models\Orcamento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrcamentoController extends Controller
{
    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;

        $orcamentos = Orcamento::query()
            ->where('user_id', $uid)
            ->with('client:id,name')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $clientes = Client::query()
            ->where('user_id', $uid)
            ->orderBy('name')
            ->get(['id', 'name']);

        $total = Orcamento::query()->where('user_id', $uid)->count();
        $aprovados = Orcamento::query()->where('user_id', $uid)->where('status', Orcamento::STATUS_APROVADO)->count();
        $pendentes = Orcamento::query()
            ->where('user_id', $uid)
            ->whereIn('status', [Orcamento::STATUS_RASCUNHO, Orcamento::STATUS_ENVIADO])
            ->count();
        $valorPipeline = (float) Orcamento::query()
            ->where('user_id', $uid)
            ->whereIn('status', [Orcamento::STATUS_RASCUNHO, Orcamento::STATUS_ENVIADO, Orcamento::STATUS_APROVADO])
            ->sum('valor_total');

        return view('comercial.orcamentos', [
            'orcamentos' => $orcamentos,
            'clientes' => $clientes,
            'totalOrcamentos' => $total,
            'orcamentosAprovados' => $aprovados,
            'orcamentosPendentes' => $pendentes,
            'valorPipeline' => $valorPipeline,
        ]);
    }

    public function store(StoreOrcamentoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $this->assertClientOwned($request, $data['client_id'] ?? null);

        Orcamento::query()->create($data);

        return redirect()->route('orcamentos.index')->with('success', 'Orçamento criado com sucesso.');
    }

    public function update(UpdateOrcamentoRequest $request, Orcamento $orcamento): RedirectResponse
    {
        abort_unless($orcamento->user_id === $request->user()->id, 403);
        $data = $request->validated();
        $this->assertClientOwned($request, $data['client_id'] ?? null);

        $orcamento->update($data);

        return redirect()->route('orcamentos.index')->with('success', 'Orçamento atualizado com sucesso.');
    }

    public function destroy(Request $request, Orcamento $orcamento): RedirectResponse
    {
        abort_unless($orcamento->user_id === $request->user()->id, 403);
        $orcamento->delete();

        return redirect()->route('orcamentos.index')->with('success', 'Orçamento removido com sucesso.');
    }

    private function assertClientOwned(Request $request, ?int $clientId): void
    {
        if ($clientId === null) {
            return;
        }

        abort_unless(
            Client::query()->where('user_id', $request->user()->id)->whereKey($clientId)->exists(),
            403
        );
    }
}

