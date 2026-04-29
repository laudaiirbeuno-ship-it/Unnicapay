<?php

namespace App\Http\Controllers;

use App\Actions\Finance\RequestWithdrawalAction;
use App\Http\Requests\StoreSaqueRequest;
use App\Models\BankAccount;
use App\Models\Saque;
use App\Models\WalletBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaqueController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->canOperateOwnFinancialWallet(), 403);

        $uid = (int) $request->user()->id;
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $sacadoMes = Saque::query()
            ->where('user_id', $uid)
            ->where('status', Saque::STATUS_CONCLUIDO)
            ->whereBetween('concluido_em', [$start, $end])
            ->sum('valor');

        $saques = Saque::query()
            ->where('user_id', $uid)
            ->with('bankAccount')
            ->orderByDesc('solicitado_em')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $wallet = WalletBalance::query()->firstOrCreate(
            ['user_id' => $uid],
            ['available_balance' => 0, 'pending_balance' => 0, 'blocked_balance' => 0]
        );

        $user = $request->user();
        $withdrawalPath = config('services.clientbase.withdrawal_path');
        $withdrawalApiEnabled = $withdrawalPath !== null && trim((string) $withdrawalPath) !== '';
        $clientbaseUuid = trim((string) ($user->clientbase_customer_uuid ?? ''));

        $pixBankAccounts = BankAccount::query()
            ->where('user_id', $uid)
            ->whereNotNull('pix_key')
            ->where('pix_key', '!=', '')
            ->orderByDesc('id')
            ->get(['id', 'bank_code', 'agency', 'pix_key']);

        return view('saques.index', [
            'sacadoMes' => $sacadoMes,
            'saques' => $saques,
            'saldoDisponivel' => $wallet->available_balance,
            'saldoPendente' => $wallet->pending_balance,
            'saldoBloqueado' => $wallet->blocked_balance,
            'withdrawalApiEnabled' => $withdrawalApiEnabled,
            'clientbaseCustomerSynced' => $clientbaseUuid !== '',
            'pixBankAccounts' => $pixBankAccounts,
            'liquidarHoras' => (int) config('finance.withdrawal_delay_hours', 48),
        ]);
    }

    public function store(StoreSaqueRequest $request, RequestWithdrawalAction $requestWithdrawal): RedirectResponse
    {
        abort_unless($request->user()?->canOperateOwnFinancialWallet(), 403);

        $data = $request->validated();
        $user = $request->user();
        $delayHours = (int) config('finance.withdrawal_delay_hours', 48);
        $flash = 'Pedido registado. O valor foi reservado (disponível → bloqueado). Aguarde aprovação e o período de '.$delayHours.'h antes da liquidação externa.';

        try {
            $requestWithdrawal->execute($user, $data, 'web');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('saques.index')->with('error', $e->getMessage());
        }

        return redirect()->route('saques.index')->with('success', $flash);
    }
}
