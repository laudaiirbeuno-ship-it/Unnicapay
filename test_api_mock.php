<?php

use App\Models\Charge;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Support\Facades\Http;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Mocking models since DB is not accessible via CLI easily in this environment
$user = new User();
$user->id = 1;
$user->email = 'admin@test.com';
$user->allow_payment_pix = true;
$user->allow_payment_boleto = true;
$user->allow_payment_cartao = true;
$user->integration_clientbase_enabled = true;

$client = new Client();
$client->id = 1;
$client->name = 'Cliente Teste';
$client->email = 'cliente@teste.com';
$client->phone = '11999999999';
$client->clientbase_uuid = 'cccccccc-1111-2222-3333-dddddddddddd';

$charge = new Charge();
$charge->id = 999;
$charge->amount = 10.50;
$charge->due_date = now()->addDays(5);
$charge->payment_method = 'PIX';
$charge->charge_kind = 'unica';
$charge->setRelation('client', $client);

echo "Simulando sincronização para Charge ID: {$charge->id}, Valor: {$charge->amount}\n";

$service = app(ClientBaseService::class);

// We need to see what payload is being generated
$reais = $charge->amount;
$unit = config('services.clientbase.billings_direct_pay_value_unit', 'reais');

echo "Unidade configurada: {$unit}\n";

// Reflection to access private method if needed, or just check formatDirectPayChargeValue logic
$reflector = new ReflectionClass($service);
$method = $reflector->getMethod('formatDirectPayChargeValue');
$method->setAccessible(true);

$value = $method->invoke($service, $charge);

echo "Valor formatado para API: " . var_export($value, true) . " (Type: " . gettype($value) . ")\n";

if ($unit === 'reais' && !is_float($value)) {
    echo "AVISO: O valor não é float mesmo com unidade 'reais'!\n";
} else {
    echo "O valor está no formato correto para a API.\n";
}
