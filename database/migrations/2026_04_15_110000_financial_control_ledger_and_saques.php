<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deve correr depois de {@see 2026_04_15_100000_create_clientbase_accounts_and_wallet_balances}
 * (criação de `wallet_balances`).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('wallet_balances', 'pending_balance')) {
            Schema::table('wallet_balances', function (Blueprint $table) {
                $table->decimal('pending_balance', 15, 2)->default(0)->after('available_balance');
            });
        }

        if (Schema::hasColumn('wallet_balances', 'pending_balance')) {
            DB::table('wallet_balances')->update(['pending_balance' => 0]);
        }

        if (! Schema::hasColumn('saques', 'approval_status')) {
            Schema::table('saques', function (Blueprint $table) {
                $table->string('approval_status', 20)->default('pendente')->after('status');
                $table->timestamp('liquidar_em')->nullable()->after('solicitado_em');
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('rejected_at')->nullable();
                $table->foreignId('rejected_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('rejection_reason', 500)->nullable();
                $table->unsignedTinyInteger('risk_score')->default(0);
                $table->string('client_request_id', 64)->nullable();
                $table->unique(['user_id', 'client_request_id']);
            });
        }

        if (Schema::hasColumn('saques', 'approval_status')) {
            DB::table('saques')->whereIn('status', ['concluido', 'processando'])->update([
                'approval_status' => 'aprovado',
                'liquidar_em' => null,
            ]);
            DB::table('saques')->where('status', 'recusado')->update([
                'approval_status' => 'recusado',
            ]);
            DB::table('saques')->where('status', 'solicitado')->update([
                'approval_status' => 'aprovado',
                'liquidar_em' => null,
            ]);
        }

        if (! Schema::hasTable('ledger_batches')) {
            Schema::create('ledger_batches', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('idempotency_key', 80)->nullable()->unique();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 40);
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('ledger_entries')) {
            Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('ledger_batches')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('bucket', 20);
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('memo', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('ledger_batches');

        Schema::table('saques', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'client_request_id']);
            $table->dropConstrainedForeignId('approved_by_user_id');
            $table->dropConstrainedForeignId('rejected_by_user_id');
            $table->dropColumn([
                'approval_status',
                'liquidar_em',
                'approved_at',
                'rejected_at',
                'rejection_reason',
                'risk_score',
                'client_request_id',
            ]);
        });

        Schema::table('wallet_balances', function (Blueprint $table) {
            $table->dropColumn('pending_balance');
        });
    }
};
