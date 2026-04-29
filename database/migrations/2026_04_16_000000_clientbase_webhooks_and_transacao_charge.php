<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientbase_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 191)->unique();
            $table->string('event_name', 120)->nullable()->index();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('transacoes', function (Blueprint $table) {
            $table->foreignId('charge_id')->nullable()->after('saque_id')->constrained('charges')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transacoes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('charge_id');
        });

        Schema::dropIfExists('clientbase_webhook_events');
    }
};
