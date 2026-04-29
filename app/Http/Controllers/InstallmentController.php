<?php

namespace App\Http\Controllers;

use App\Models\Installment;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class InstallmentController extends Controller
{
    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $base = Installment::query()->where('user_id', $uid);

        $total = (clone $base)->count();
        $pagos = (clone $base)->where('status', 'paid')->count();
        $pendentes = (clone $base)->where('status', 'pending')->count();
        $vencidos = (clone $base)->where('status', 'overdue')->count();

        $installments = $base->with('client:id,name')
            ->orderByDesc('created_at')
            ->paginate(15);

        $clientes = Client::query()
            ->where('user_id', $uid)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('parcelamento.index', [
            'total' => $total,
            'pagos' => $pagos,
            'pendentes' => $pendentes,
            'vencidos' => $vencidos,
            'pctPagos' => $total > 0 ? round(100 * $pagos / $total) : 0,
            'pctPendentes' => $total > 0 ? round(100 * $pendentes / $total) : 0,
            'pctVencidos' => $total > 0 ? round(100 * $vencidos / $total) : 0,
            'installments' => $installments,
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

        Installment::create($data);

        return redirect()->route('parcelamento.index')->with('success', 'Parcelamento criado com sucesso.');
    }

    public function update(Request $request, Installment $installment): RedirectResponse
    {
        abort_unless($installment->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0.01',
            'total_cycles' => 'required|integer|min:1',
            'payment_method' => 'nullable|string',
            'status' => 'required|string',
        ]);

        $installment->update($data);

        return redirect()->route('parcelamento.index')->with('success', 'Parcelamento atualizado com sucesso.');
    }

    public function destroy(Request $request, Installment $installment): RedirectResponse
    {
        abort_unless($installment->user_id === $request->user()->id, 403);
        $installment->delete();

        return redirect()->route('parcelamento.index')->with('success', 'Parcelamento removido com sucesso.');
    }
}
