<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relatorios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tipo_relatorio', 120);
            $table->date('periodo_inicio');
            $table->date('periodo_fim');
            $table->decimal('receita_total', 14, 2);
            $table->unsignedInteger('total_clientes');
            $table->decimal('taxa_inadimplencia', 5, 2);
            $table->timestamps();

            $table->index(['user_id', 'periodo_inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relatorios');
    }
};
