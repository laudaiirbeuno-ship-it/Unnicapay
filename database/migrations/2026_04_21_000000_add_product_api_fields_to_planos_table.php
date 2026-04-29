<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planos', function (Blueprint $table) {
            $table->text('description')->nullable()->after('nome');
            $table->string('sku', 120)->nullable()->after('description');
            $table->string('clientbase_product_uuid', 64)->nullable()->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('planos', function (Blueprint $table) {
            $table->dropColumn(['description', 'sku', 'clientbase_product_uuid']);
        });
    }
};
