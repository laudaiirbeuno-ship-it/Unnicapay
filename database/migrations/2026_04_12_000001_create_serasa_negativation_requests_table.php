<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serasa_negativation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('contract_reference', 191);
            $table->decimal('debt_amount', 12, 2);
            $table->text('debt_description')->nullable();
            $table->date('snapshot_oldest_due_date')->nullable();
            $table->unsignedInteger('snapshot_overdue_invoice_count')->default(0);
            $table->string('status', 32)->default('registrado');
            $table->timestamps();

            $table->index(['user_id', 'client_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serasa_negativation_requests');
    }
};
