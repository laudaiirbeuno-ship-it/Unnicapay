<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name')->default('');
            $table->string('cnpj', 32)->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 4)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('contrato_social_path')->nullable();
            $table->decimal('faturamento', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
