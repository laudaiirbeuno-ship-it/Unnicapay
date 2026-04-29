<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'split_commission_mode')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('split_commission_mode', 16)->default('percent');
                $table->decimal('split_commission_percent', 8, 4)->nullable();
                $table->decimal('split_commission_fixed', 15, 2)->nullable();
            });
        }

        if (! Schema::hasTable('payment_splits')) {
            Schema::create('payment_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transacoes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 32);
            $table->decimal('amount', 15, 2);
            $table->decimal('percentage', 10, 4)->nullable();
            $table->timestamp('released_to_available_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['transaction_id', 'user_id', 'role']);
            $table->index(['user_id', 'created_at']);
            $table->index(['source_user_id', 'created_at']);
            $table->index('released_to_available_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_splits');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'split_commission_mode',
                'split_commission_percent',
                'split_commission_fixed',
            ]);
        });
    }
};
