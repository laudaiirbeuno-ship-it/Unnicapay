<?php

namespace App\Http\Controllers;

use App\Models\Carne;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class CarneController extends Controller
{
    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $base = Carne::query()->where('user_id', $uid);

        $total = (clone $base)->count();
        $pagos = (clone $base)->where('status', 'paid')->count();
        $pendentes = (clone $base)->where('status', 'pending')->count();
        $vencidos = (clone $base)->where('status', 'overdue')->count();

        $carnes = $base->with('client:id,name')
            ->orderByDesc('created_at')
            ->paginate(15);

        $clientes = Client::query()
            ->where('user_id', $uid)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('carnes.index', [
            'total' => $total,
            'pagos' => $pagos,
            'pendentes' => $pendentes,
            'vencidos' => $vencidos,
            'pctPagos' => $total > 0 ? round(100 * $pagos / $total) : 0,
            'pctPendentes' => $total > 0 ? round(100 * $pendentes / $total) : 0,
            'pctVencidos' => $total > 0 ? round(100 * $vencidos / $total) : 0,
            'carnes' => $carnes,
            'clientes' => $clientes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0.01',
            'total_cycles' => 'required|integer|min:1',
            'payment_method' => 'nullable|string',
        ]);

        $data['user_id'] = $request->user()->id;
        $data['status'] = 'pending';

        Carne::create($data);

        return redirect()->route('carnes.index')->with('success', 'Carnê criado com sucesso.');
    }

    public function update(Request $request, Carne $carne): RedirectResponse
    {
        abort_unless($carne->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0.01',
            'total_cycles' => 'required|integer|min:1',
            'payment_method' => 'nullable|string',
            'status' => 'required|string',
        ]);

        $carne->update($data);

        return redirect()->route('carnes.index')->with('success', 'Carnê atualizado com sucesso.');
    }

    public function destroy(Request $request, Carne $carne): RedirectResponse
    {
        abort_unless($carne->user_id === $request->user()->id, 403);
        $carne->delete();

        return redirect()->route('carnes.index')->with('success', 'Carnê removido com sucesso.');
    }
}
