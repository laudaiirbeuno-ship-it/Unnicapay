<?php

// Simple check to verify user settings
require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

$user = \App\Models\User::where('email', 'superadmin@unnicapay.local')->first();

if (!$user) {
    echo "User not found\n";
    exit(1);
}

echo "User ID: " . $user->id . "\n";
echo "Email: " . $user->email . "\n";
echo "Integration Enabled: " . ($user->integration_clientbase_enabled ? "YES" : "NO") . "\n";
echo "API Token Set: " . (filled($user->clientbase_api_token) ? "YES (" . substr($user->clientbase_api_token, 0, 20) . "...)" : "NO") . "\n";
echo "Customer UUID: " . ($user->clientbase_customer_uuid ?? "NULL") . "\n";

// Also check if user can access the endpoint
echo "\n=== API ACCESS ===\n";
echo "Would pass auth check: " . (filled($user->clientbase_api_token) && $user->integration_clientbase_enabled ? "YES" : "NO") . "\n";
