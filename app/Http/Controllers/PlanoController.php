<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlanoRequest;
use App\Http\Requests\UpdatePlanoRequest;
use App\Models\Plano;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PlanoController extends Controller
{
    public function __construct(
        private readonly ClientBaseService $clientBase
    ) {}

    public function store(StorePlanoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $plano = Plano::query()->create($data);

        try {
            $this->clientBase->syncCatalogProduct($request->user(), $plano);
        } catch (\Throwable $e) {
            Log::warning('ClientBase Products: falha após criar plano local', [
                'plano_id' => $plano->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('meus-planos.index')
                ->with('warning', 'Plano guardado localmente. Catálogo remoto: '.$e->getMessage());
        }

        return redirect()->route('meus-planos.index')->with('success', 'Plano criado com sucesso.');
    }

    public function update(UpdatePlanoRequest $request, Plano $plano): RedirectResponse
    {
        abort_unless($plano->user_id === $request->user()->id, 403);
        $plano->update($request->validated());

        try {
            $this->clientBase->syncCatalogProduct($request->user(), $plano->fresh());
        } catch (\Throwable $e) {
            Log::warning('ClientBase Products: falha após atualizar plano local', [
                'plano_id' => $plano->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('meus-planos.index')
                ->with('warning', 'Plano atualizado localmente. Catálogo remoto: '.$e->getMessage());
        }

        return redirect()->route('meus-planos.index')->with('success', 'Plano atualizado com sucesso.');
    }

    public function destroy(Request $request, Plano $plano): RedirectResponse
    {
        abort_unless($plano->user_id === $request->user()->id, 403);

        $remoteError = null;
        try {
            $this->clientBase->deleteCatalogProductOnClientBase($request->user(), $plano);
        } catch (\Throwable $e) {
            $remoteError = $e->getMessage();
            Log::warning('ClientBase Products: falha ao remover plano remoto', [
                'plano_id' => $plano->id,
                'message' => $remoteError,
            ]);
        }

        $plano->delete();

        if ($remoteError !== null) {
            return redirect()->route('meus-planos.index')
                ->with('warning', 'Plano removido localmente. Remoção no catálogo remoto: '.$remoteError);
        }

        return redirect()->route('meus-planos.index')->with('success', 'Plano removido com sucesso.');
    }

    public function toggleStatus(Request $request, Plano $plano): RedirectResponse
    {
        abort_unless($plano->user_id === $request->user()->id, 403);

        $plano->update([
            'status' => $plano->status === Plano::STATUS_ATIVO
                ? Plano::STATUS_INATIVO
                : Plano::STATUS_ATIVO,
        ]);

        try {
            $this->clientBase->syncCatalogProduct($request->user(), $plano->fresh());
        } catch (\Throwable $e) {
            Log::warning('ClientBase Products: falha ao sincronizar após alternar status (plano)', [
                'plano_id' => $plano->id,
                'message' => $e->getMessage(),
            ]);

            return back()->with('warning', 'Status atualizado localmente. Catálogo remoto: '.$e->getMessage());
        }

        return back()->with('success', 'Status do plano atualizado.');
    }
}
