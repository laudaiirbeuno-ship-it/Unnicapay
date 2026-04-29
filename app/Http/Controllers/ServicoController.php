<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServicoRequest;
use App\Http\Requests\UpdateServicoRequest;
use App\Models\Servico;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ServicoController extends Controller
{
    public function __construct(
        private readonly ClientBaseService $clientBase
    ) {}

    public function store(StoreServicoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $servico = Servico::query()->create($data);

        try {
            $this->clientBase->syncCatalogProduct($request->user(), $servico);
        } catch (\Throwable $e) {
            Log::warning('ClientBase Products: falha após criar serviço local', [
                'servico_id' => $servico->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('meus-servicos.index')
                ->with('warning', 'Serviço guardado localmente. Catálogo remoto: '.$e->getMessage());
        }

        return redirect()->route('meus-servicos.index')->with('success', 'Serviço criado com sucesso.');
    }

    public function update(UpdateServicoRequest $request, Servico $servico): RedirectResponse
    {
        abort_unless($servico->user_id === $request->user()->id, 403);
        $servico->update($request->validated());

        try {
            $this->clientBase->syncCatalogProduct($request->user(), $servico->fresh());
        } catch (\Throwable $e) {
            Log::warning('ClientBase Products: falha após atualizar serviço local', [
                'servico_id' => $servico->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('meus-servicos.index')
                ->with('warning', 'Serviço atualizado localmente. Catálogo remoto: '.$e->getMessage());
        }

        return redirect()->route('meus-servicos.index')->with('success', 'Serviço atualizado com sucesso.');
    }

    public function destroy(Request $request, Servico $servico): RedirectResponse
    {
        abort_unless($servico->user_id === $request->user()->id, 403);

        $remoteError = null;
        try {
            $this->clientBase->deleteCatalogProductOnClientBase($request->user(), $servico);
        } catch (\Throwable $e) {
            $remoteError = $e->getMessage();
            Log::warning('ClientBase Products: falha ao remover serviço remoto', [
                'servico_id' => $servico->id,
                'message' => $remoteError,
            ]);
        }

        $servico->delete();

        if ($remoteError !== null) {
            return redirect()->route('meus-servicos.index')
                ->with('warning', 'Serviço removido localmente. Remoção no catálogo remoto: '.$remoteError);
        }

        return redirect()->route('meus-servicos.index')->with('success', 'Serviço removido com sucesso.');
    }

    public function toggleStatus(Request $request, Servico $servico): RedirectResponse
    {
        abort_unless($servico->user_id === $request->user()->id, 403);

        $servico->update([
            'status' => $servico->status === Servico::STATUS_ATIVO
                ? Servico::STATUS_INATIVO
                : Servico::STATUS_ATIVO,
        ]);

        try {
            $this->clientBase->syncCatalogProduct($request->user(), $servico->fresh());
        } catch (\Throwable $e) {
            Log::warning('ClientBase Products: falha ao sincronizar após alternar status (serviço)', [
                'servico_id' => $servico->id,
                'message' => $e->getMessage(),
            ]);

            return back()->with('warning', 'Status atualizado localmente. Catálogo remoto: '.$e->getMessage());
        }

        return back()->with('success', 'Status do serviço atualizado.');
    }
}
