<?php

use App\Models\Charge;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Support\Facades\Log;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = User::whereHas('role', fn($q) => $q->where('name', Role::COMERCIANTE))->first();
if (!$user) {
    echo "Nenhum comerciante encontrado.\n";
    exit(1);
}

$client = Client::where('user_id', $user->id)->first();
if (!$client) {
    echo "Nenhum cliente encontrado para o comerciante {$user->email}.\n";
    exit(1);
}

echo "Usando User: {$user->email} (ID: {$user->id})\n";
echo "Usando Client: {$client->email} (ID: {$client->id})\n";

$service = app(ClientBaseService::class);

$charge = Charge::create([
    'user_id' => $user->id,
    'client_id' => $client->id,
    'amount' => 10.00,
    'status' => Charge::STATUS_PENDENTE,
    'category' => 'Teste API Manual',
    'issued_at' => now(),
    'due_date' => now()->addDays(5),
    'payment_method' => 'PIX',
    'charge_kind' => 'unica',
]);

echo "Cobrança local criada ID: {$charge->id}. Valor: {$charge->amount}\n";

try {
    echo "Iniciando sincronização com ClientBase...\n";
    $service->syncChargeToClientBaseBillings($user, $charge);
    $charge->refresh();
    echo "SUCESSO: Cobrança sincronizada.\n";
    echo "UUID: " . ($charge->clientbase_product_link_uuid ?? 'N/A') . "\n";
    echo "URL: " . ($charge->clientbase_checkout_url ?? 'N/A') . "\n";
} catch (\Exception $e) {
    echo "ERRO NA API: " . $e->getMessage() . "\n";
}
