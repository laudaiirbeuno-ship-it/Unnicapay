<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('saque_id')->nullable()->constrained('saques')->nullOnDelete();
            $table->string('tipo', 10);
            $table->string('categoria', 40);
            $table->string('descricao', 255);
            $table->decimal('valor', 12, 2);
            $table->string('status', 20)->default('concluida');
            $table->timestamp('ocorrido_em');
            $table->timestamps();

            $table->index(['user_id', 'ocorrido_em']);
            $table->index(['user_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transacoes');
    }
};
