<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Console\Command;

class TestBankAccountApi extends Command
{
    protected $signature = 'test:bank-account-api';

    protected $description = 'Test bank account API integration';

    public function handle(ClientBaseService $service): int
    {
        $this->line('=== TESTING BANK ACCOUNT API ===');

        // Find a test user
        $user = User::query()
            ->where('integration_clientbase_enabled', true)
            ->whereNotNull('clientbase_api_token')
            ->whereNotNull('clientbase_customer_uuid')
            ->first();

        if (!$user) {
            $this->error('❌ No user found with ClientBase integration.');
            $this->info('Need: integration_clientbase_enabled=true + clientbase_api_token + clientbase_customer_uuid');
            return 1;
        }

        $this->info("✅ Found test user: {$user->email} (ID: {$user->id})");
        $this->line("   Token: " . substr((string) $user->clientbase_api_token, 0, 20) . '...');
        $this->line("   Customer UUID: {$user->clientbase_customer_uuid}");
        $this->newLine();

        // Test 1: List Banks
        $this->line('--- TEST 1: GET /v1/bancos (listBanksCatalog) ---');
        try {
            $banks = $service->listBanksCatalog();
            $this->info("✅ Banks loaded: " . count($banks) . ' banks');

            if (count($banks) > 0) {
                $firstBank = $banks[0];
                $code = $firstBank['code'] ?? $firstBank['bank_code'] ?? $firstBank['id'] ?? 'N/A';
                $name = $firstBank['name'] ?? $firstBank['full_name'] ?? 'N/A';
                $uuid = $firstBank['uuid'] ?? 'N/A';
                $this->line("   First bank: {$code} - {$name}");
                $this->line("   Bank UUID: {$uuid}");
            }
        } catch (\Throwable $e) {
            $this->error('❌ Error loading banks: ' . $e->getMessage());
        }

        $this->newLine();

        // Test 2: List Bank Accounts
        $this->line('--- TEST 2: GET /v1/contas_bancarias (listBankAccountsForUser) ---');
        try {
            $accounts = $service->listBankAccountsForUser($user);
            $this->info("✅ Accounts loaded: " . count($accounts) . ' accounts');

            if (count($accounts) > 0) {
                foreach ($accounts as $i => $acc) {
                    $bankCode = $acc['bank_code'] ?? 'N/A';
                    $agency = $acc['agency'] ?? 'N/A';
                    $account = $acc['account'] ?? 'N/A';
                    $this->line("   [{$i}] Bank: {$bankCode} | Agency: {$agency} | Account: {$account}");
                }
            } else {
                $this->line('   (no accounts yet)');
            }
        } catch (\Throwable $e) {
            $this->error('❌ Error loading accounts: ' . $e->getMessage());
        }

        $this->newLine();

        // Test 3: Create Bank Account
        $this->line('--- TEST 3: POST /v1/contas_bancarias (createBankAccountForUser) ---');

        $banks = $service->listBanksCatalog();
        if (empty($banks)) {
            $this->warn('⚠️  No banks available to test account creation.');
        } else {
            $testBank = $banks[0];
            $bankCode = (string) ($testBank['code'] ?? $testBank['bank_code'] ?? $testBank['id']);

            $payload = [
                'bank_code' => $bankCode,
                'agency' => '0001',
                'account' => '123456',
                'account_digit' => '7',
                'account_type' => 'checking',
                'pix_key' => 'test@example.com',
            ];

            $this->line('Payload:');
            $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            try {
                $result = $service->createBankAccountForUser($user, $payload);

                $this->info('✅ Account created successfully!');
                $this->line('Response:');
                $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                // Extract UUID
                $uuid = $result['record']['uuid'] ?? $result['uuid'] ?? null;
                if ($uuid) {
                    $this->line("   Returned UUID: {$uuid}");

                    // Test 4: Verify account in list
                    $this->newLine();
                    $this->line('--- TEST 4: Verify account exists in list ---');
                    $updated = $service->listBankAccountsForUser($user);
                    $this->info("Account count: " . count($updated));

                    // Clean up
                    $this->newLine();
                    $this->line('--- CLEANUP: Deleting test account ---');
                    try {
                        $service->deleteBankAccountForUser($user, (string) $uuid);
                        $this->info('✅ Test account deleted');
                    } catch (\Throwable $e) {
                        $this->warn('⚠️  Could not delete test account: ' . $e->getMessage());
                    }
                }
            } catch (\Throwable $e) {
                $this->error('❌ Error creating account: ' . $e->getMessage());
                $this->line('Code: ' . $e->getCode());
                if ($e->getPrevious()) {
                    $this->line('Previous: ' . $e->getPrevious()->getMessage());
                }
            }
        }

        $this->newLine();
        $this->info('=== TEST COMPLETE ===');

        return 0;
    }
}
