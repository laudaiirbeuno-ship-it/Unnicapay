<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inadimplencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->decimal('valor_em_atraso', 12, 2);
            $table->unsignedInteger('dias_em_atraso');
            $table->date('ultima_cobranca_enviada')->nullable();
            $table->string('status', 20)->default('cobrando');
            $table->timestamps();

            $table->unique(['user_id', 'client_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inadimplencias');
    }
};
