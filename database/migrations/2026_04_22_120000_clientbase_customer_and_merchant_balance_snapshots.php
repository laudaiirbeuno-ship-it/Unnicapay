<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientbase_accounts', function (Blueprint $table): void {
            $table->json('customer_record_json')->nullable()->after('status');
            $table->timestamp('customer_record_synced_at')->nullable()->after('customer_record_json');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->json('clientbase_merchant_balance_record')->nullable()->after('clientbase_customer_uuid');
            $table->timestamp('clientbase_merchant_balance_synced_at')->nullable()->after('clientbase_merchant_balance_record');
        });
    }

    public function down(): void
    {
        Schema::table('clientbase_accounts', function (Blueprint $table): void {
            $table->dropColumn(['customer_record_json', 'customer_record_synced_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['clientbase_merchant_balance_record', 'clientbase_merchant_balance_synced_at']);
        });
    }
};
