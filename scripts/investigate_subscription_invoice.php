<?php

declare(strict_types=1);

use App\Services\ClientBase\ClientBaseMaster;
use Illuminate\Support\Facades\Http;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$subscriptionUuid = (string) ($argv[1] ?? 'd6cb0513-c03b-43c9-b4bc-fb99b782fec3');
$customerUuid = (string) ($argv[2] ?? '113cdf4b-8cf3-40a5-b74f-7f25b8c0d33b');

$token = ClientBaseMaster::apiToken();
if (! is_string($token) || trim($token) === '') {
    fwrite(STDERR, "Token MASTER ausente.\n");
    exit(1);
}

$base = rtrim((string) config('services.clientbase.base_url'), '/');

$requests = [
    ['GET', '/v3/product_links/'.$subscriptionUuid, []],
    ['GET', '/v3/product_links/'.$subscriptionUuid.'/billings', []],
    ['GET', '/v3/product_links/'.$subscriptionUuid.'/billing', []],
    ['GET', '/v1/product_links/'.$subscriptionUuid.'/billings', []],
    ['GET', '/v1/product_links/'.$subscriptionUuid.'/billing', []],
    ['GET', '/v1/billings', ['customer_uuid' => $customerUuid]],
    ['GET', '/v1/billings', ['customer_uuid' => $customerUuid, 'status' => 'pending']],
    ['GET', '/v1/billings', ['status' => 'pending']],
    ['GET', '/v1/billings', ['status' => 'active']],
];

foreach ($requests as [$method, $path, $query]) {
    $url = $base.$path;
    $response = Http::timeout(45)
        ->acceptJson()
        ->withToken($token)
        ->get($url, $query);

    $json = $response->json();
    $json = is_array($json) ? $json : [];

    echo "=== {$method} {$path} ".json_encode($query, JSON_UNESCAPED_UNICODE)." ===\n";
    echo 'HTTP '.$response->status()."\n";
    echo 'message='.($json['message'] ?? '')."\n";

    if (isset($json['record']) && is_array($json['record'])) {
        $record = $json['record'];
        echo 'record.uuid='.($record['uuid'] ?? '')."\n";
        echo 'record.link='.($record['link'] ?? '')."\n";
        echo 'record.status='.($record['status'] ?? '')."\n";
        echo 'record.due_type='.($record['due_type'] ?? '')."\n";
        echo 'record.charge_type='.($record['charge_type'] ?? '')."\n";
        echo 'record.frequency='.($record['frequency'] ?? '')."\n";
    }

    $records = $json['records'] ?? [];
    if (is_array($records)) {
        echo 'records_count='.count($records)."\n";
        $hits = 0;
        foreach ($records as $item) {
            if (! is_array($item)) {
                continue;
            }
            $flat = json_encode($item, JSON_UNESCAPED_UNICODE);
            if (! is_string($flat)) {
                continue;
            }
            if (str_contains($flat, $subscriptionUuid) || str_contains($flat, 'Assinatura #3') || str_contains($flat, 'unnicapay_subscription_id')) {
                $hits++;
                echo "--- hit {$hits} ---\n";
                echo 'uuid='.($item['uuid'] ?? '')."\n";
                echo 'status='.($item['status'] ?? '')."\n";
                echo 'due_date='.($item['due_date'] ?? '')."\n";
                echo 'amount_billed='.($item['amount_billed'] ?? '')."\n";
                echo 'invoice_url='.($item['invoice_url'] ?? '')."\n";
                echo 'bank_slip_url='.($item['bank_slip_url'] ?? '')."\n";
                echo 'link='.($item['link'] ?? '')."\n";
                echo 'recurrence_cycle='.($item['recurrence_cycle'] ?? '')."\n";
                echo 'metadata='.(isset($item['metadata']) ? json_encode($item['metadata'], JSON_UNESCAPED_UNICODE) : '')."\n";
            }
            if ($hits >= 5) {
                break;
            }
        }
        echo 'hits='.$hits."\n";
    }

    echo "\n";
}
