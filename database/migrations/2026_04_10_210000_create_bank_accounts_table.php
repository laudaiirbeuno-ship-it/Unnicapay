<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('clientbase_uuid', 64)->nullable()->index();
            $table->string('bank_code', 32);
            $table->string('agency', 16);
            $table->string('account', 32);
            $table->string('account_digit', 4)->nullable();
            $table->string('account_type', 16);
            $table->string('holder_name', 160)->nullable();
            $table->string('holder_document', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
