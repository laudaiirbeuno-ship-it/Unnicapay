<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssinaturaRequest;
use App\Http\Requests\UpdateAssinaturaRequest;
use App\Models\Client;
use App\Models\Plano;
use App\Models\Subscription;
use App\Services\ClientBase\ClientBaseService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssinaturaController extends Controller
{
    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;

        $base = Subscription::query()->where('user_id', $uid);

        $total = (clone $base)->count();
        $ativas = (clone $base)->where('status', Subscription::STATUS_ATIVA)->count();
        $canceladas = (clone $base)->where('status', Subscription::STATUS_CANCELADA)->count();

        $mrr = (clone $base)
            ->where('status', Subscription::STATUS_ATIVA)
            ->get()
            ->sum(fn (Subscription $s) => $s->monthlyNormalizedAmount());

        $pctAtivasSobreTotal = $total > 0 ? round(100 * $ativas / $total) : 0;
        $pctCanceladasSobreTotal = $total > 0 ? round(100 * $canceladas / $total) : 0;

        $assinaturas = Subscription::query()
            ->where('user_id', $uid)
            ->with(['client:id,name', 'plano:id,nome,tipo,status,valor'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $clientes = Client::query()
            ->where('user_id', $uid)
            ->orderBy('name')
            ->get(['id', 'name']);

        $planosAtivos = Plano::query()
            ->where('user_id', $uid)
            ->where('status', Plano::STATUS_ATIVO)
            ->orderBy('nome')
            ->get(['id', 'nome', 'tipo', 'valor', 'status']);

        $planosCatalogo = Plano::query()
            ->where('user_id', $uid)
            ->orderByRaw("case when status = 'ativo' then 0 else 1 end")
            ->orderBy('nome')
            ->get(['id', 'nome', 'tipo', 'valor', 'status']);

        return view('assinaturas.index', [
            'totalAssinaturas' => $total,
            'assinaturasAtivas' => $ativas,
            'assinaturasCanceladas' => $canceladas,
            'mrr' => $mrr,
            'pctAtivasSobreTotal' => $pctAtivasSobreTotal,
            'pctCanceladasSobreTotal' => $pctCanceladasSobreTotal,
            'assinaturas' => $assinaturas,
            'clientes' => $clientes,
            'planosAtivos' => $planosAtivos,
            'planosCatalogo' => $planosCatalogo,
        ]);
    }

    public function store(StoreAssinaturaRequest $request, ClientBaseService $clientBase): RedirectResponse
    {
        $data = $request->validated();
        $this->assertClientOwned($request, (int) $data['client_id']);

        $plano = Plano::query()
            ->where('user_id', $request->user()->id)
            ->where('status', Plano::STATUS_ATIVO)
            ->whereKey((int) $data['plano_id'])
            ->firstOrFail();

        $next = Carbon::parse((string) $data['next_charge_date']);
        $totalCycles = isset($data['total_cycles']) ? (int) $data['total_cycles'] : 12;
        $totalCycles = max(1, min(240, $totalCycles));

        $subscription = Subscription::query()->create([
            'user_id' => $request->user()->id,
            'client_id' => (int) $data['client_id'],
            'plano_id' => $plano->id,
            'plan' => $plano->tipo,
            'amount' => $plano->valor,
            'next_charge_date' => $data['next_charge_date'],
            'status' => $data['status'] ?? Subscription::STATUS_ATIVA,
            'recurrence_frequency' => Subscription::clientBaseFrequencyFromPlan($plano->tipo),
            'total_cycles' => $totalCycles,
            'due_day' => max(1, min(28, (int) $next->format('d'))),
        ]);

        try {
            $clientBase->syncSubscriptionRecurrence($request->user(), $subscription->fresh(['client', 'plano']));
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('assinaturas.index')
                ->with('warning', 'Assinatura criada localmente; recorrências remotas: '.$e->getMessage());
        }

        return redirect()->route('assinaturas.index')->with('success', 'Assinatura criada com sucesso.');
    }

    public function update(UpdateAssinaturaRequest $request, Subscription $assinatura, ClientBaseService $clientBase): RedirectResponse
    {
        abort_unless($assinatura->user_id === $request->user()->id, 403);
        $data = $request->validated();
        $this->assertClientOwned($request, (int) $data['client_id']);

        $plano = Plano::query()
            ->where('user_id', $request->user()->id)
            ->whereKey((int) $data['plano_id'])
            ->firstOrFail();

        $next = Carbon::parse((string) $data['next_charge_date']);
        $totalCycles = isset($data['total_cycles']) ? (int) $data['total_cycles'] : (int) ($assinatura->total_cycles ?? 12);
        $totalCycles = max(1, min(240, $totalCycles));

        $assinatura->update([
            'client_id' => (int) $data['client_id'],
            'plano_id' => $plano->id,
            'plan' => $plano->tipo,
            'amount' => $plano->valor,
            'next_charge_date' => $data['next_charge_date'],
            'status' => $data['status'],
            'recurrence_frequency' => Subscription::clientBaseFrequencyFromPlan($plano->tipo),
            'total_cycles' => $totalCycles,
            'due_day' => max(1, min(28, (int) $next->format('d'))),
        ]);

        try {
            $clientBase->syncSubscriptionRecurrence($request->user(), $assinatura->fresh(['client', 'plano']));
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('assinaturas.index')
                ->with('warning', 'Assinatura atualizada localmente; recorrências remotas: '.$e->getMessage());
        }

        return redirect()->route('assinaturas.index')->with('success', 'Assinatura atualizada com sucesso.');
    }

    public function destroy(Request $request, Subscription $assinatura): RedirectResponse
    {
        abort_unless($assinatura->user_id === $request->user()->id, 403);
        $assinatura->delete();

        return redirect()->route('assinaturas.index')->with('success', 'Assinatura removida com sucesso.');
    }

    public function pausar(Request $request, Subscription $assinatura, ClientBaseService $clientBase): RedirectResponse
    {
        abort_unless($assinatura->user_id === $request->user()->id, 403);
        if ($assinatura->status !== Subscription::STATUS_ATIVA) {
            return redirect()->route('assinaturas.index')->with('success', 'Somente assinaturas ativas podem ser pausadas.');
        }
        $assinatura->update(['status' => Subscription::STATUS_PAUSADA]);

        try {
            $clientBase->pushSubscriptionRecurrenceStatus($request->user(), $assinatura->fresh(), Subscription::STATUS_PAUSADA);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('assinaturas.index')->with('warning', 'Assinatura pausada localmente. Sincronização remota: '.$e->getMessage());
        }

        return redirect()->route('assinaturas.index')->with('success', 'Assinatura pausada.');
    }

    public function cancelar(Request $request, Subscription $assinatura, ClientBaseService $clientBase): RedirectResponse
    {
        abort_unless($assinatura->user_id === $request->user()->id, 403);
        if ($assinatura->status === Subscription::STATUS_CANCELADA) {
            return redirect()->route('assinaturas.index');
        }
        $assinatura->update(['status' => Subscription::STATUS_CANCELADA]);

        try {
            $clientBase->pushSubscriptionRecurrenceStatus($request->user(), $assinatura->fresh(), Subscription::STATUS_CANCELADA);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('assinaturas.index')->with('warning', 'Assinatura cancelada localmente. Sincronização remota: '.$e->getMessage());
        }

        return redirect()->route('assinaturas.index')->with('success', 'Assinatura cancelada.');
    }

    public function reativar(Request $request, Subscription $assinatura, ClientBaseService $clientBase): RedirectResponse
    {
        abort_unless($assinatura->user_id === $request->user()->id, 403);
        if ($assinatura->status !== Subscription::STATUS_PAUSADA) {
            return redirect()->route('assinaturas.index')->with('success', 'Somente assinaturas pausadas podem ser reativadas.');
        }
        $assinatura->update(['status' => Subscription::STATUS_ATIVA]);

        try {
            $clientBase->pushSubscriptionRecurrenceStatus($request->user(), $assinatura->fresh(), Subscription::STATUS_ATIVA);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('assinaturas.index')->with('warning', 'Assinatura reativada localmente. Sincronização remota: '.$e->getMessage());
        }

        return redirect()->route('assinaturas.index')->with('success', 'Assinatura reativada.');
    }

    private function assertClientOwned(Request $request, int $clientId): void
    {
        abort_unless(
            Client::query()->where('user_id', $request->user()->id)->whereKey($clientId)->exists(),
            403
        );
    }
}
