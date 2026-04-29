<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->string('first_payment_delay_mode', 32)->nullable();
            $table->date('first_payment_custom_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn(['first_payment_delay_mode', 'first_payment_custom_date']);
        });
    }
};
