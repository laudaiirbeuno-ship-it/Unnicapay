<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contas_pagar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('fornecedor', 160);
            $table->string('descricao', 255);
            $table->decimal('valor', 12, 2);
            $table->date('data_vencimento');
            $table->string('status', 20)->default('Pendente');
            $table->timestamp('data_pagamento')->nullable();
            $table->string('categoria', 20)->default('Outro');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'data_vencimento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contas_pagar');
    }
};
