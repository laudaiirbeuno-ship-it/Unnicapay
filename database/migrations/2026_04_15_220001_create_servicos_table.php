<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nome', 160);
            $table->text('description')->nullable();
            $table->string('sku', 120)->nullable();
            $table->unsignedSmallInteger('duracao_estimada_minutos')->nullable();
            $table->decimal('valor', 12, 2);
            $table->string('status', 20)->default('ativo');
            $table->string('clientbase_product_uuid', 64)->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicos');
    }
};
