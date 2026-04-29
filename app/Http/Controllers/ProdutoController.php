<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProdutoRequest;
use App\Http\Requests\UpdateProdutoRequest;
use App\Models\Produto;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProdutoController extends Controller
{
    public function __construct(
        private readonly ClientBaseService $clientBase
    ) {}

    public function store(StoreProdutoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $produto = Produto::query()->create($data);

        try {
            $this->clientBase->syncCatalogProduct($request->user(), $produto);
        } catch (\Throwable $e) {
            Log::warning('ClientBase Products: falha após criar produto local', [
                'produto_id' => $produto->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('meus-produtos.index')
                ->with('warning', 'Produto guardado localmente. Catálogo remoto: '.$e->getMessage());
        }

        return redirect()->route('meus-produtos.index')->with('success', 'Produto criado com sucesso.');
    }

    public function update(UpdateProdutoRequest $request, Produto $produto): RedirectResponse
    {
        abort_unless($produto->user_id === $request->user()->id, 403);
        $produto->update($request->validated());

        try {
            $this->clientBase->syncCatalogProduct($request->user(), $produto->fresh());
        } catch (\Throwable $e) {
            Log::warning('ClientBase Products: falha após atualizar produto local', [
                'produto_id' => $produto->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('meus-produtos.index')
                ->with('warning', 'Produto atualizado localmente. Catálogo remoto: '.$e->getMessage());
        }

        return redirect()->route('meus-produtos.index')->with('success', 'Produto atualizado com sucesso.');
    }

    public function destroy(Request $request, Produto $produto): RedirectResponse
    {
        abort_unless($produto->user_id === $request->user()->id, 403);

        $remoteError = null;
        try {
            $this->clientBase->deleteCatalogProductOnClientBase($request->user(), $produto);
        } catch (\Throwable $e) {
            $remoteError = $e->getMessage();
            Log::warning('ClientBase Products: falha ao remover produto remoto', [
                'produto_id' => $produto->id,
                'message' => $remoteError,
            ]);
        }

        $produto->delete();

        if ($remoteError !== null) {
            return redirect()->route('meus-produtos.index')
                ->with('warning', 'Produto removido localmente. Remoção no catálogo remoto: '.$remoteError);
        }

        return redirect()->route('meus-produtos.index')->with('success', 'Produto removido com sucesso.');
    }

    public function toggleStatus(Request $request, Produto $produto): RedirectResponse
    {
        abort_unless($produto->user_id === $request->user()->id, 403);

        $produto->update([
            'status' => $produto->status === Produto::STATUS_ATIVO
                ? Produto::STATUS_INATIVO
                : Produto::STATUS_ATIVO,
        ]);

        try {
            $this->clientBase->syncCatalogProduct($request->user(), $produto->fresh());
        } catch (\Throwable $e) {
            Log::warning('ClientBase Products: falha ao sincronizar após alternar status (produto)', [
                'produto_id' => $produto->id,
                'message' => $e->getMessage(),
            ]);

            return back()->with('warning', 'Status atualizado localmente. Catálogo remoto: '.$e->getMessage());
        }

        return back()->with('success', 'Status do produto atualizado.');
    }
}
