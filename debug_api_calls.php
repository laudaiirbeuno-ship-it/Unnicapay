<?php

use App\Models\Charge;
use App\Models\Client;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Support\Facades\Http;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = app(ClientBaseService::class);

// Mock data based on typical values seen in logs
$user = new User();
$user->id = 1;
$user->allow_payment_pix = true;

$client = new Client();
$client->id = 1;
$client->name = 'Teste Debug';
$client->email = 'teste@debug.com';
$client->phone = '11999999999';
$client->clientbase_uuid = 'cccccccc-1111-2222-3333-dddddddddddd'; // Replace with a real one if known

$charge = new Charge();
$charge->id = mt_rand(1000, 9999);
$charge->amount = 15.00;
$charge->due_date = now()->addDays(5);
$charge->payment_method = 'PIX';
$charge->charge_kind = 'unica';
$charge->setRelation('client', $client);

echo "--- TESTE DE FORMATO DE VALOR ---\n";
$units = ['reais', 'centavos', 'reais_string'];

foreach ($units as $unit) {
    config(['services.clientbase.billings_direct_pay_value_unit' => $unit]);
    
    // Use reflection to call private formatDirectPayChargeValue
    $reflector = new ReflectionClass($service);
    $method = $reflector->getMethod('formatDirectPayChargeValue');
    $method->setAccessible(true);
    $value = $method->invoke($service, $charge);
    
    echo "Unidade: {$unit} => Valor: " . var_export($value, true) . " (Type: " . gettype($value) . ")\n";
}

echo "\n--- TESTE DE CHAMADA REAL (SIMULADA) ---\n";
// This will fail if the token is invalid or DB is needed for ensureCustomerUuid
// But we want to see the error message from the API
try {
    echo "Tentando enviar cobrança real para a API...\n";
    // We bypass ensureCustomerUuid by setting it manually if possible or just letting it run
    $service->syncChargeToClientBaseBillings($user, $charge);
    echo "SUCESSO!\n";
} catch (\Exception $e) {
    echo "ERRO CAPTURADO: " . $e->getMessage() . "\n";
}
