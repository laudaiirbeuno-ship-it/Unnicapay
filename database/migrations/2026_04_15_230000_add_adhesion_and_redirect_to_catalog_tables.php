<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['planos', 'produtos', 'servicos'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('has_adhesion_fee')->default(false);
                $table->decimal('adhesion_fee', 12, 2)->nullable();
                $table->string('first_payment_delay_mode', 32)->default('none');
                $table->date('first_payment_custom_date')->nullable();
                $table->string('redirect_after_payment_url', 2048)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['planos', 'produtos', 'servicos'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn([
                    'has_adhesion_fee',
                    'adhesion_fee',
                    'first_payment_delay_mode',
                    'first_payment_custom_date',
                    'redirect_after_payment_url',
                ]);
            });
        }
    }
};
