<?php

use App\Models\Charge;
use App\Models\Client;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// 1. Resolve o Token Real (sem usar o banco se possível, ou capturando erro)
try {
    $token = \App\Services\ClientBase\ClientBaseMaster::apiToken();
} catch (\Exception $e) {
    echo "Erro ao buscar token: " . $e->getMessage() . "\n";
    $token = null;
}

if (!$token) {
    echo "ERRO: Token não encontrado. Verifique se CLIENTBASE_MASTER_API_TOKEN está no .env\n";
    exit(1);
}

$baseUrl = rtrim(config('services.clientbase.base_url'), '/');
$path = '/v1/billings/direct_pay';
$url = $baseUrl . $path;

echo "URL: {$url}\n";

// 2. Dados de Teste (Mock de Cliente e Cobrança)
$customerUuid = '00000000-0000-0000-0000-000000000000'; // Substitua por um UUID real se tiver

$payloads = [
    'float_number' => [
        'customer_uuid' => $customerUuid,
        'value' => 10.50,
        'due_date' => date('Y-m-d', strtotime('+5 days')),
        'billing_type' => 'PIX',
        'description' => 'Teste Unnicapay Float',
    ],
    'string_number' => [
        'customer_uuid' => $customerUuid,
        'value' => '10.50',
        'due_date' => date('Y-m-d', strtotime('+5 days')),
        'billing_type' => 'PIX',
        'description' => 'Teste Unnicapay String',
    ],
    'integer_cents' => [
        'customer_uuid' => $customerUuid,
        'value' => 1050,
        'due_date' => date('Y-m-d', strtotime('+5 days')),
        'billing_type' => 'PIX',
        'description' => 'Teste Unnicapay Cents',
    ]
];

foreach ($payloads as $name => $data) {
    echo "\n--- TESTANDO: {$name} ---\n";
    
    $response = Http::withToken($token)
        ->acceptJson()
        ->asJson()
        ->post($url, $data);
        
    echo "Status: " . $response->status() . "\n";
    echo "Resposta: " . $response->body() . "\n";
    
    if ($response->successful()) {
        echo ">>> SUCESSO com {$name}!\n";
    } else {
        echo ">>> FALHA com {$name}.\n";
    }
}
