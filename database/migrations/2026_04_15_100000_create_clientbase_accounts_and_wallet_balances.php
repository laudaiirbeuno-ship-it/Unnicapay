<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientbase_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('customer_uuid', 64)->nullable()->index();
            $table->string('status', 32)->default('active');
            $table->timestamps();
        });

        Schema::create('wallet_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('available_balance', 15, 2)->default(0);
            $table->decimal('blocked_balance', 15, 2)->default(0);
            $table->timestamps();
        });

        if (Schema::hasColumn('users', 'clientbase_customer_uuid')) {
            DB::table('users')->whereNotNull('clientbase_customer_uuid')->orderBy('id')->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('clientbase_accounts')->updateOrInsert(
                        ['user_id' => $row->id],
                        [
                            'customer_uuid' => $row->clientbase_customer_uuid,
                            'status' => 'active',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            });
        }

        DB::table('users')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('wallet_balances')->updateOrInsert(
                    ['user_id' => $row->id],
                    [
                        'available_balance' => 0,
                        'blocked_balance' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_balances');
        Schema::dropIfExists('clientbase_accounts');
    }
};
