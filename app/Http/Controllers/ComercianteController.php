<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComercianteController extends Controller
{
    /**
     * Contas de painel (comerciantes), excluindo logins de portal CRM (managed_by_user_id).
     * Pendente = ainda não enviou documentação para análise; aprovado = documentação enviada (acesso ao painel liberado).
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $viewer = $request->user();

        $base = User::query()
            ->with(['role', 'company'])
            ->whereNull('managed_by_user_id')
            ->whereHas('role', fn ($q) => $q->where('name', Role::COMERCIANTE));

        if ($viewer->isAdminRevenda()) {
            $base->where('admin_revenda_user_id', $viewer->id);
        }

        $todos = (clone $base)
            ->orderByDesc('created_at')
            ->get();

        $pendentes = (clone $base)
            ->where(function ($q) {
                // Fallback para quando a coluna ainda não existe no banco
                if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'documentation_status')) {
                    $q->whereNull('documentation_status')
                        ->orWhere('documentation_status', 'pending');
                } else {
                    $q->whereNull('documentation_submitted_at');
                }
            })
            ->orderByDesc('created_at')
            ->get();

        $aprovados = (clone $base)
            ->where(function ($q) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'documentation_status')) {
                    $q->where('documentation_status', 'approved');
                } else {
                    $q->whereNotNull('documentation_submitted_at');
                }
            })
            ->orderByDesc('documentation_submitted_at')
            ->get();

        return view('comerciante.index', [
            'todos' => $todos,
            'pendentes' => $pendentes,
            'aprovados' => $aprovados,
        ]);
    }

    public function approve(Request $request, User $comerciante)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $comerciante->update([
            'documentation_status' => 'approved',
            'documentation_submitted_at' => now(),
        ]);

        return back()->with('success', "Comerciante {$comerciante->name} aprovado com sucesso.");
    }

    public function reject(Request $request, User $comerciante)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $comerciante->update([
            'documentation_status' => 'rejected',
            'documentation_rejection_reason' => $request->reason,
            'documentation_submitted_at' => null, // Permite que ele envie de novo se necessário
        ]);

        return back()->with('success', "Comerciante {$comerciante->name} reprovado.");
    }
}
