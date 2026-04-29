<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/vendor/autoload.php';
require __DIR__.'/bootstrap/app.php';

$app = app();

// Test 1: Check if a user exists with integration
echo "=== TEST BANK ACCOUNT API ===\n\n";

// Get a test user with ClientBase integration
$user = \App\Models\User::query()
    ->where('integration_clientbase_enabled', true)
    ->whereNotNull('clientbase_api_token')
    ->whereNotNull('clientbase_customer_uuid')
    ->first();

if (!$user) {
    echo "❌ No user found with ClientBase integration.\n";
    echo "   Need: integration_clientbase_enabled=true + clientbase_api_token + clientbase_customer_uuid\n";
    exit(1);
}

echo "✅ Found test user: {$user->email} (ID: {$user->id})\n";
echo "   Token: " . substr((string)$user->clientbase_api_token, 0, 20) . "...\n";
echo "   Customer UUID: {$user->clientbase_customer_uuid}\n\n";

$service = app(\App\Services\ClientBase\ClientBaseService::class);

// Test 1: List Banks
echo "--- TEST 1: GET /v1/bancos ---\n";
try {
    $banks = $service->listBanksCatalog();
    echo "✅ Banks loaded: " . count($banks) . " banks\n";
    if (count($banks) > 0) {
        $firstBank = $banks[0];
        echo "   First bank: " . ($firstBank['code'] ?? $firstBank['bank_code'] ?? $firstBank['id'] ?? 'N/A') . " - " . ($firstBank['name'] ?? $firstBank['full_name'] ?? 'N/A') . "\n";
        echo "   Bank UUID sample: " . ($firstBank['uuid'] ?? 'N/A') . "\n";
    }
} catch (\Throwable $e) {
    echo "❌ Error loading banks: " . $e->getMessage() . "\n";
}

echo "\n";

// Test 2: List Bank Accounts
echo "--- TEST 2: GET /v1/contas_bancarias ---\n";
try {
    $accounts = $service->listBankAccountsForUser($user);
    echo "✅ Accounts loaded: " . count($accounts) . " accounts\n";
    if (count($accounts) > 0) {
        foreach ($accounts as $i => $acc) {
            echo "   [{$i}] Bank: " . ($acc['bank_code'] ?? 'N/A') . " | Agency: " . ($acc['agency'] ?? 'N/A') . " | Account: " . ($acc['account'] ?? 'N/A') . "\n";
        }
    }
} catch (\Throwable $e) {
    echo "❌ Error loading accounts: " . $e->getMessage() . "\n";
}

echo "\n";

// Test 3: Create Bank Account
echo "--- TEST 3: POST /v1/contas_bancarias ---\n";

// Get first bank UUID to test with
$banks = $service->listBanksCatalog();
if (empty($banks)) {
    echo "⚠️  No banks available to test account creation.\n";
} else {
    $testBankUuid = $banks[0]['uuid'] ?? $banks[0]['code'] ?? $banks[0]['id'];
    
    if (!$testBankUuid) {
        echo "⚠️  Cannot extract bank UUID from first bank.\n";
    } else {
        echo "Testing with bank UUID: {$testBankUuid}\n";
        
        $payload = [
            'bank_code' => (string)($banks[0]['code'] ?? $banks[0]['bank_code'] ?? $banks[0]['id']),
            'agency' => '0001',
            'account' => '123456',
            'account_digit' => '7',
            'account_type' => 'checking',
            'pix_key' => 'test@example.com',
        ];
        
        echo "Payload: " . json_encode($payload, JSON_PRETTY_PRINT) . "\n";
        
        try {
            $result = $service->createBankAccountForUser($user, $payload);
            
            echo "✅ Account created successfully!\n";
            echo "Response: " . json_encode($result, JSON_PRETTY_PRINT) . "\n";
            
            // Extract UUID
            $uuid = $result['record']['uuid'] ?? $result['uuid'] ?? null;
            if ($uuid) {
                echo "   Returned UUID: {$uuid}\n";
                
                // Test 4: Verify account was created by listing
                echo "\n--- TEST 4: Verify account exists in list ---\n";
                $updated = $service->listBankAccountsForUser($user);
                echo "Now have " . count($updated) . " accounts\n";
                
                // Clean up test
                echo "\n--- CLEANUP: Deleting test account ---\n";
                try {
                    $service->deleteBankAccountForUser($user, (string)$uuid);
                    echo "✅ Test account deleted\n";
                } catch (\Throwable $e) {
                    echo "⚠️  Could not delete test account: " . $e->getMessage() . "\n";
                }
            }
        } catch (\Throwable $e) {
            echo "❌ Error creating account: " . $e->getMessage() . "\n";
            echo "Code: " . $e->getCode() . "\n";
            if ($e->getPrevious()) {
                echo "Previous: " . $e->getPrevious()->getMessage() . "\n";
            }
        }
    }
}

echo "\n=== TEST COMPLETE ===\n";
