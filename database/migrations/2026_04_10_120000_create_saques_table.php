<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('valor', 12, 2);
            $table->string('destino', 255);
            $table->string('status', 20)->default('solicitado');
            $table->timestamp('solicitado_em');
            $table->timestamp('concluido_em')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'solicitado_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saques');
    }
};
