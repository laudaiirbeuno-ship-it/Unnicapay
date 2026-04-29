<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saques', function (Blueprint $table) {
            $table->string('clientbase_transfer_ref', 128)->nullable()->after('destino');
        });
    }

    public function down(): void
    {
        Schema::table('saques', function (Blueprint $table) {
            $table->dropColumn('clientbase_transfer_ref');
        });
    }
};
