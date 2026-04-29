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

// 1. Get the real token from .env or config
$token = \App\Services\ClientBase\ClientBaseMaster::apiToken();
if (!$token) {
    echo "ERRO: Token não encontrado (nem no .env nem no banco)\n";
    // If DB fails, we might need to hardcode it for testing if the user can provide it,
    // but let's try to get it from the app context first.
}

$baseUrl = rtrim(config('services.clientbase.base_url'), '/');
$path = '/v1/billings/direct_pay';
$url = $baseUrl . $path;

echo "URL: {$url}\n";
echo "Token: " . substr($token, 0, 10) . "...\n";

// 2. Prepare multiple payload variations to find what works
$payloads = [
    'float_value' => [
        'customer_uuid' => '00000000-0000-0000-0000-000000000000', // Dummy but valid format
        'value' => 15.50,
        'due_date' => date('Y-m-d', strtotime('+5 days')),
        'billing_type' => 'PIX',
        'description' => 'Teste Debug Float',
    ],
    'int_cents' => [
        'customer_uuid' => '00000000-0000-0000-0000-000000000000',
        'value' => 1550,
        'due_date' => date('Y-m-d', strtotime('+5 days')),
        'billing_type' => 'PIX',
        'description' => 'Teste Debug Cents',
    ],
    'string_value' => [
        'customer_uuid' => '00000000-0000-0000-0000-000000000000',
        'value' => '15.50',
        'due_date' => date('Y-m-d', strtotime('+5 days')),
        'billing_type' => 'PIX',
        'description' => 'Teste Debug String',
    ]
];

foreach ($payloads as $name => $data) {
    echo "\n--- TESTANDO: {$name} ---\n";
    echo "Payload: " . json_encode($data) . "\n";
    
    $response = Http::withToken($token)
        ->acceptJson()
        ->asJson()
        ->post($url, $data);
        
    echo "Status: " . $response->status() . "\n";
    echo "Body: " . $response->body() . "\n";
    
    if ($response->successful()) {
        echo ">>> SUCESSO com {$name}!\n";
    } else {
        echo ">>> FALHA com {$name}.\n";
    }
}
