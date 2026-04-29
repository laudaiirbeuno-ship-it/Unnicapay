<?php

use App\Models\Charge;
use App\Services\ChargeContaReceberSync;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contas_receber', function (Blueprint $table) {
            $table->foreignId('charge_id')
                ->nullable()
                ->after('user_id')
                ->constrained('charges')
                ->cascadeOnDelete();
            $table->unique('charge_id');
        });

        Charge::query()->orderBy('id')->chunkById(100, function ($charges): void {
            foreach ($charges as $charge) {
                ChargeContaReceberSync::sync($charge);
            }
        });
    }

    public function down(): void
    {
        Schema::table('contas_receber', function (Blueprint $table) {
            $table->dropConstrainedForeignId('charge_id');
        });
    }
};
