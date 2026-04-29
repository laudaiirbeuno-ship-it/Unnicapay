<?php

namespace App\Http\Controllers;

use App\Actions\Clients\CreateMerchantCrmClientAction;
use App\Http\Requests\StoreClienteRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function __construct(
        private readonly ClientBaseService $clientBaseService,
        private readonly CreateMerchantCrmClientAction $createMerchantCrmClient,
    ) {}

    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $v = Charge::STATUS_VENCIDO;
        $p = Charge::STATUS_PENDENTE;
        $today = now()->toDateString();

        $total = Client::where('user_id', $uid)->count();
        $novosMes = Client::where('user_id', $uid)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $inadimplentes = Client::query()
            ->where('user_id', $uid)
            ->whereExists(function ($q) use ($uid, $v, $p, $today): void {
                $q->selectRaw('1')
                    ->from('charges')
                    ->whereColumn('charges.client_id', 'clients.id')
                    ->where('charges.user_id', $uid)
                    ->where(function ($q2) use ($v, $p, $today): void {
                        $q2->where('charges.status', $v)
                            ->orWhere(function ($q3) use ($p, $today): void {
                                $q3->where('charges.status', $p)
                                    ->whereDate('charges.due_date', '<', $today);
                            });
                    });
            })
            ->count();

        $ativos = max(0, $total - $inadimplentes);

        $pctAtivosSobreTotal = $total > 0 ? round(100 * $ativos / $total) : 0;
        $pctInadSobreTotal = $total > 0 ? round(100 * $inadimplentes / $total) : 0;

        $clients = Client::query()
            ->where('user_id', $uid)
            ->with(['portalUser.role'])
            ->select('clients.*')
            ->selectRaw(
                '(EXISTS (
                    SELECT 1 FROM charges
                    WHERE charges.client_id = clients.id
                    AND charges.user_id = ?
                    AND (
                        charges.status = ?
                        OR (charges.status = ? AND charges.due_date < ?)
                    )
                )) as is_inadimplente',
                [$uid, $v, $p, $today]
            )
            ->orderByDesc('clients.id')
            ->paginate(15)
            ->withQueryString();

        return view('clientes.index', [
            'totalClientes' => $total,
            'clientesAtivos' => $ativos,
            'clientesInadimplentes' => $inadimplentes,
            'novosClientesMes' => $novosMes,
            'pctAtivosSobreTotal' => $pctAtivosSobreTotal,
            'pctInadSobreTotal' => $pctInadSobreTotal,
            'clients' => $clients,
            'assignableRoles' => Role::query()
                ->whereIn('name', Role::portalRoleNamesAssignableBy($request->user()))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $owner = $request->user();

        $result = $this->createMerchantCrmClient->execute($owner, $data, abortOnRemoteSyncFailure: false);

        if ($result['sync_error'] !== null) {
            Log::warning('ClientBase Customers: falha ao criar remoto no cadastro', [
                'client_id' => $result['client']->id,
                'message' => $result['sync_error'],
            ]);

            return redirect()->route('clientes.index')
                ->with('warning', 'Cliente cadastrado localmente. Sincronização com a ClientBase: '.$result['sync_error']);
        }

        return redirect()->route('clientes.index')->with('success', 'Cliente cadastrado com sucesso.');
    }

    public function update(UpdateClienteRequest $request, Client $cliente): RedirectResponse
    {
        abort_unless($cliente->user_id === $request->user()->id, 403);
        $cliente->update($request->validated());
        $cliente->refresh();

        $remoteError = null;
        try {
            $this->clientBaseService->updateCustomerRecord($request->user(), $cliente);
        } catch (\Throwable $e) {
            $remoteError = $e->getMessage();
            Log::warning('ClientBase Customers: falha ao atualizar remoto', [
                'client_id' => $cliente->id,
                'message' => $remoteError,
            ]);
        }

        if ($remoteError !== null) {
            return redirect()->route('clientes.index')
                ->with('warning', 'Cliente atualizado localmente. Sincronização com o sistema remoto: '.$remoteError);
        }

        return redirect()->route('clientes.index')->with('success', 'Cliente atualizado com sucesso.');
    }

    public function destroy(Request $request, Client $cliente): RedirectResponse
    {
        abort_unless($cliente->user_id === $request->user()->id, 403);

        $portalUserId = $cliente->portal_user_id;

        $remoteError = null;
        try {
            $this->clientBaseService->deleteCustomerRecord($request->user(), $cliente);
        } catch (\Throwable $e) {
            $remoteError = $e->getMessage();
            Log::warning('ClientBase Customers: falha ao remover remoto', [
                'client_id' => $cliente->id,
                'message' => $remoteError,
            ]);
        }

        DB::transaction(function () use ($cliente, $portalUserId): void {
            $cliente->delete();
            if ($portalUserId !== null) {
                User::query()->whereKey($portalUserId)->delete();
            }
        });

        if ($remoteError !== null) {
            return redirect()->route('clientes.index')
                ->with('warning', 'Cliente removido localmente. Remoção no sistema remoto: '.$remoteError);
        }

        return redirect()->route('clientes.index')->with('success', 'Cliente removido com sucesso.');
    }

    public function historico(Request $request, Client $cliente): View
    {
        abort_unless($cliente->user_id === $request->user()->id, 403);

        $charges = $cliente->charges()
            ->orderByDesc('issued_at')
            ->paginate(20)
            ->withQueryString();

        return view('clientes.historico', [
            'cliente' => $cliente,
            'charges' => $charges,
        ]);
    }
}
