<?php

use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\CarneController;
use App\Http\Controllers\AssinaturaController;
use App\Http\Controllers\ComercialController;
use App\Http\Controllers\CobrancaController;
use App\Http\Controllers\RemoteCobrancaListingController;
use App\Http\Controllers\ContaPagarController;
use App\Http\Controllers\ContaReceberController;
use App\Http\Controllers\FinanceChatController;
use App\Http\Controllers\FinancialAdjustmentController;
use App\Http\Controllers\FinancialNetworkController;
use App\Http\Controllers\FinancialPlatformController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ClienteHistoricoPorClienteController;
use App\Http\Controllers\ClienteListaController;
use App\Http\Controllers\ClienteNegativarController;
use App\Http\Controllers\ComercianteController;
use App\Http\Controllers\OrcamentoController;
use App\Http\Controllers\MeusPlanosController;
use App\Http\Controllers\MeusProdutosController;
use App\Http\Controllers\MeusServicosController;
use App\Http\Controllers\PlanoController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\ServicoController;
use App\Http\Controllers\InadimplenciaController;
use App\Http\Controllers\NotaFiscalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\SaqueController;
use App\Http\Controllers\TransacaoController;
use App\Http\Controllers\WithdrawalApprovalController;
use App\Http\Controllers\WithdrawalSettlementController;
use App\Http\Controllers\PublicCheckoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

/** Rotas públicas de checkout customizado (sem autenticação) */
Route::prefix('checkout')->group(function (): void {
    Route::get('/{publicToken}', [PublicCheckoutController::class, 'show'])->name('checkout.show');
    Route::get('/{publicToken}/details', [PublicCheckoutController::class, 'details'])->name('checkout.details');
    Route::post('/{publicToken}/pay', [PublicCheckoutController::class, 'processPayment'])->name('checkout.pay');
});

$painelBase = ['auth', 'verified', 'merchant.painel', 'documentacao.enviada'];
$painelComerciante = array_merge($painelBase, ['tenant.comerciante']);
$painelFinanceiroProprio = array_merge($painelBase, ['financial.own']);

/** Superadmin: gestão de comerciantes. */
Route::middleware(array_merge($painelBase, ['superadmin']))->group(function (): void {
    Route::get('/comerciante', [ComercianteController::class, 'index'])->name('comerciante.index');
    Route::post('/comerciante/{comerciante}/approve', [ComercianteController::class, 'approve'])->name('comerciante.approve');
    Route::post('/comerciante/{comerciante}/reject', [ComercianteController::class, 'reject'])->name('comerciante.reject');
});

    /** Painel operacional do comerciante (e superadmin). */
    Route::middleware($painelComerciante)->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/split', [DashboardController::class, 'split'])->middleware('superadmin')->name('split.index');

    Route::get('/cobrancas/criar', [CobrancaController::class, 'create'])->name('cobrancas.create');
    Route::get('/cobrancas', [CobrancaController::class, 'index'])->name('cobrancas.index');
    Route::post('/cobrancas', [CobrancaController::class, 'store'])->name('cobrancas.store');
    Route::get('/cobrancas/simulador-parcelamento', [CobrancaController::class, 'simuladorParcelamento'])->name('cobrancas.simulador-parcelamento');
    Route::post('/cobrancas/lote-clientbase', [CobrancaController::class, 'criarLoteClientBase'])->name('cobrancas.lote-clientbase');
    Route::put('/cobrancas/{cobranca}', [CobrancaController::class, 'update'])->name('cobrancas.update');
    Route::delete('/cobrancas/{cobranca}', [CobrancaController::class, 'destroy'])->name('cobrancas.destroy');
    Route::post('/cobrancas/{cobranca}/gerar-boleto', [CobrancaController::class, 'gerarBoleto'])->name('cobrancas.gerar-boleto');
    Route::post('/cobrancas/{cobranca}/gerar-pix', [CobrancaController::class, 'gerarPix'])->name('cobrancas.gerar-pix');
    Route::post('/cobrancas/{cobranca}/cobrar-cartao', [CobrancaController::class, 'cobrarCartao'])->name('cobrancas.cobrar-cartao');
    Route::post('/cobrancas/{cobranca}/marcar-paga', [CobrancaController::class, 'marcarComoPaga'])->name('cobrancas.marcar-paga');
    Route::post('/cobrancas/{cobranca}/reenviar', [CobrancaController::class, 'reenviar'])->name('cobrancas.reenviar');
    Route::post('/cobrancas/{cobranca}/estornar-clientbase', [CobrancaController::class, 'estornarClientBase'])->name('cobrancas.estornar-clientbase');
    Route::post('/cobrancas/{cobranca}/visualizada-clientbase', [CobrancaController::class, 'marcarVisualizadaClientBase'])->name('cobrancas.visualizada-clientbase');
    Route::post('/cobrancas/{cobranca}/cancelar-pagamento-direto-clientbase', [CobrancaController::class, 'cancelarPagamentoDiretoClientBase'])->name('cobrancas.cancelar-pagamento-direto-clientbase');
    Route::post('/cobrancas/{cobranca}/antecipar', [CobrancaController::class, 'antecipar'])->name('cobrancas.antecipar');
    Route::post('/cobrancas/{cobranca}/cancelar', [CobrancaController::class, 'cancelar'])->name('cobrancas.cancelar');
    Route::get('/cobrancas/{cobranca}/detalhes-fatura', [CobrancaController::class, 'detalhesFatura'])->name('cobrancas.detalhes-fatura');

    Route::get('/parcelamento', [InstallmentController::class, 'index'])->name('parcelamento.index');
    Route::post('/parcelamento', [InstallmentController::class, 'store'])->name('parcelamento.store');
    Route::put('/parcelamento/{installment}', [InstallmentController::class, 'update'])->name('parcelamento.update');
    Route::delete('/parcelamento/{installment}', [InstallmentController::class, 'destroy'])->name('parcelamento.destroy');

    Route::get('/carnes', [CarneController::class, 'index'])->name('carnes.index');
    Route::post('/carnes', [CarneController::class, 'store'])->name('carnes.store');
    Route::put('/carnes/{carne}', [CarneController::class, 'update'])->name('carnes.update');
    Route::delete('/carnes/{carne}', [CarneController::class, 'destroy'])->name('carnes.destroy');

    Route::resource('assinaturas', AssinaturaController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('assinaturas/{assinatura}/pausar', [AssinaturaController::class, 'pausar'])->name('assinaturas.pausar');
    Route::post('assinaturas/{assinatura}/cancelar', [AssinaturaController::class, 'cancelar'])->name('assinaturas.cancelar');
    Route::post('assinaturas/{assinatura}/reativar', [AssinaturaController::class, 'reativar'])->name('assinaturas.reativar');

    Route::get('clientes/lista', [ClienteListaController::class, 'index'])->name('clientes.lista');
    Route::get('clientes/historico-por-clientes', [ClienteHistoricoPorClienteController::class, 'index'])->name('clientes.historico-por-clientes');
    Route::get('clientes/negativar', [ClienteNegativarController::class, 'index'])->name('clientes.negativar.index');
    Route::post('clientes/negativar', [ClienteNegativarController::class, 'store'])->name('clientes.negativar.store');
    Route::get('clientes/{cliente}/historico', [ClienteController::class, 'historico'])->name('clientes.historico');
    Route::resource('clientes', ClienteController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::post('inadimplencias/{inadimplencia}/cobranca-automatica', [InadimplenciaController::class, 'cobrancaAutomatica'])->name('inadimplencias.cobranca-automatica');
    Route::post('inadimplencias/{inadimplencia}/whatsapp', [InadimplenciaController::class, 'whatsapp'])->name('inadimplencias.whatsapp');
    Route::post('inadimplencias/{inadimplencia}/email', [InadimplenciaController::class, 'email'])->name('inadimplencias.email');
    Route::post('inadimplencias/{inadimplencia}/negativado', [InadimplenciaController::class, 'negativado'])->name('inadimplencias.negativado');
    Route::resource('inadimplencias', InadimplenciaController::class)->only(['index', 'update', 'destroy']);

    Route::resource('relatorios', RelatorioController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('contas-receber', [ContaReceberController::class, 'index'])->name('contas-receber.index');
    Route::post('contas-receber', [ContaReceberController::class, 'store'])->name('contas-receber.store');
    Route::put('contas-receber/{contaReceber}', [ContaReceberController::class, 'update'])->name('contas-receber.update');
    Route::delete('contas-receber/{contaReceber}', [ContaReceberController::class, 'destroy'])->name('contas-receber.destroy');
    Route::post('contas-receber/{contaReceber}/gerar-boleto', [ContaReceberController::class, 'gerarBoleto'])->name('contas-receber.gerar-boleto');
    Route::post('contas-receber/{contaReceber}/gerar-pix', [ContaReceberController::class, 'gerarPix'])->name('contas-receber.gerar-pix');
    Route::post('contas-receber/{contaReceber}/marcar-pago', [ContaReceberController::class, 'marcarPago'])->name('contas-receber.marcar-pago');

    Route::get('contas-pagar', [ContaPagarController::class, 'index'])->name('contas-pagar.index');
    Route::post('contas-pagar', [ContaPagarController::class, 'store'])->name('contas-pagar.store');
    Route::put('contas-pagar/{contaPagar}', [ContaPagarController::class, 'update'])->name('contas-pagar.update');
    Route::delete('contas-pagar/{contaPagar}', [ContaPagarController::class, 'destroy'])->name('contas-pagar.destroy');
    Route::post('contas-pagar/{contaPagar}/marcar-pago', [ContaPagarController::class, 'marcarPago'])->name('contas-pagar.marcar-pago');

    Route::redirect('planos', '/meus-planos', 301)->name('planos.index');
    Route::get('meus-planos', [MeusPlanosController::class, 'index'])->name('meus-planos.index');
    Route::post('planos', [PlanoController::class, 'store'])->name('planos.store');
    Route::put('planos/{plano}', [PlanoController::class, 'update'])->name('planos.update');
    Route::delete('planos/{plano}', [PlanoController::class, 'destroy'])->name('planos.destroy');
    Route::post('planos/{plano}/toggle-status', [PlanoController::class, 'toggleStatus'])->name('planos.toggle-status');

    Route::get('meus-produtos', [MeusProdutosController::class, 'index'])->name('meus-produtos.index');
    Route::redirect('produtos', '/meus-produtos', 301)->name('produtos.index');
    Route::post('produtos', [ProdutoController::class, 'store'])->name('produtos.store');
    Route::put('produtos/{produto}', [ProdutoController::class, 'update'])->name('produtos.update');
    Route::delete('produtos/{produto}', [ProdutoController::class, 'destroy'])->name('produtos.destroy');
    Route::post('produtos/{produto}/toggle-status', [ProdutoController::class, 'toggleStatus'])->name('produtos.toggle-status');

    Route::get('meus-servicos', [MeusServicosController::class, 'index'])->name('meus-servicos.index');
    Route::post('servicos', [ServicoController::class, 'store'])->name('servicos.store');
    Route::put('servicos/{servico}', [ServicoController::class, 'update'])->name('servicos.update');
    Route::delete('servicos/{servico}', [ServicoController::class, 'destroy'])->name('servicos.destroy');
    Route::post('servicos/{servico}/toggle-status', [ServicoController::class, 'toggleStatus'])->name('servicos.toggle-status');

    Route::resource('orcamentos', OrcamentoController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('novo-contrato', [ComercialController::class, 'novoContrato'])->name('contratos.novo');

    Route::get('notas-fiscais', [NotaFiscalController::class, 'index'])->name('notas-fiscais.index');
});

/** Carteira própria / extrato — comerciante, superadmin ou admin revenda (escopo user_id). */
Route::middleware($painelFinanceiroProprio)->group(function (): void {
    Route::get('transacoes', [TransacaoController::class, 'index'])->name('transacoes.index');
    Route::get('saques', [SaqueController::class, 'index'])->name('saques.index');
    Route::post('saques', [SaqueController::class, 'store'])->name('saques.store');
});

/** Superadmin: visão global (leitura) e aprovações — não opera saldo de terceiros como se fosse seu. */
Route::middleware(array_merge($painelBase, ['superadmin']))->prefix('financeiro')->name('financeiro.')->group(function (): void {
    Route::get('plataforma', [FinancialPlatformController::class, 'index'])->name('plataforma');
    Route::post('ajuste', [FinancialAdjustmentController::class, 'store'])->name('ajuste');
    Route::get('saques-aprovacao', [WithdrawalApprovalController::class, 'index'])->name('saques-aprovacao.index');
    Route::post('saques/{saque}/aprovar', [WithdrawalApprovalController::class, 'approve'])->name('saques.aprovar');
    Route::post('saques/{saque}/recusar', [WithdrawalApprovalController::class, 'reject'])->name('saques.recusar');
    Route::post('saques/{saque}/concluir', [WithdrawalSettlementController::class, 'complete'])->name('saques.concluir');
});

/** Admin revenda: agregados da rede (sem saldo global da plataforma). */
Route::middleware(array_merge($painelBase, ['finance.network.revenda']))->group(function (): void {
    Route::get('financeiro/rede', [FinancialNetworkController::class, 'index'])->name('financeiro.rede');
});

    Route::middleware('auth')->group(function (): void {
        Route::get('/notifications/mark-as-read', function() {
            auth()->user()->unreadNotifications->markAsRead();
            return back();
        })->name('notifications.markAsRead');

        Route::post('/ai-finance/chat', [FinanceChatController::class, 'ask'])->name('ai-finance.chat');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'updatePersonal'])->name('profile.update');
    Route::post('/profile/documentacao/enviar', [ProfileController::class, 'submitDocumentation'])->name('profile.documentacao.enviar');
    Route::patch('/profile/empresa', [ProfileController::class, 'updateCompany'])->name('profile.empresa.update');
    Route::patch('/profile/personalizacao', [ProfileController::class, 'updateCustomization'])->name('profile.personalizacao.update');
    Route::patch('/profile/integracoes', [ProfileController::class, 'updateIntegrations'])->name('profile.integracoes.update');
    Route::patch('/profile/split-pagamento', [ProfileController::class, 'updatePaymentSplit'])->name('profile.split-pagamento.update');
    Route::patch('/profile/politica-financeira', [ProfileController::class, 'updateFinancialPolicy'])->name('profile.politica-financeira.update');
    Route::patch('/profile/personalizacao-fatura', [ProfileController::class, 'updateInvoiceCustomization'])->name('profile.personalizacao-fatura.update');
    Route::post('/profile/contas-bancarias', [ProfileController::class, 'storeBankAccount'])->name('profile.contas-bancarias.store');
    Route::delete('/profile/contas-bancarias/{bankAccount}', [ProfileController::class, 'destroyBankAccount'])
        ->name('profile.contas-bancarias.destroy');
    Route::get('/profile/integracoes/whatsapp/qrcode', [ProfileController::class, 'whatsappQrCode'])->name('profile.integracoes.whatsapp.qrcode');
    Route::post('/profile/integracoes/sms/testar-mensagem', [ProfileController::class, 'testSmsMessage'])->name('profile.integracoes.sms.test-message');
    Route::post('/profile/integracoes/smtp/testar-mensagem', [ProfileController::class, 'testSmtpMessage'])->name('profile.integracoes.smtp.test-message');
    Route::post('/profile/integracoes/whatsapp/testar-mensagem', [ProfileController::class, 'testWhatsappMessage'])->name('profile.integracoes.whatsapp.test-message');
    Route::match(['post', 'patch'], '/profile/integracoes/testar/{channel}', [ProfileController::class, 'testIntegration'])->name('profile.integracoes.testar');
    Route::post('/profile/integracoes/clientbase/atualizar-customer', [ProfileController::class, 'refreshClientbaseCustomer'])
        ->name('profile.integracoes.clientbase.refresh-customer');
    Route::post('/profile/integracoes/clientbase/registar-customer', [ProfileController::class, 'registerClientbaseCustomer'])
        ->name('profile.integracoes.clientbase.register-customer');
    Route::post('/profile/2fa', [ProfileController::class, 'toggleTwoFactor'])->name('profile.2fa.toggle');
    Route::post('/profile/sessoes/revogar', [ProfileController::class, 'revokeSessions'])->name('profile.sessions.revoke');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
