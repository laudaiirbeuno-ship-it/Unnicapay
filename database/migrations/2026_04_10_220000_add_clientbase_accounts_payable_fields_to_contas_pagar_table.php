<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contas_pagar', function (Blueprint $table) {
            $table->string('clientbase_accounts_payable_uuid', 64)->nullable()->after('user_id')->index();
            $table->string('document_number', 64)->nullable()->after('fornecedor');
            $table->string('supplier_document', 20)->nullable()->after('document_number');
            $table->text('notes')->nullable()->after('descricao');
            $table->string('payment_method', 40)->nullable()->after('data_pagamento');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('valor');
            $table->decimal('interest_amount', 12, 2)->default(0)->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('contas_pagar', function (Blueprint $table) {
            $table->dropColumn([
                'clientbase_accounts_payable_uuid',
                'document_number',
                'supplier_document',
                'notes',
                'payment_method',
                'discount_amount',
                'interest_amount',
            ]);
        });
    }
};
