<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('clientbase_customer_group_uuid', 64)->nullable()->after('integration_clientbase_online');
            $table->string('clientbase_product_uuid', 64)->nullable()->after('clientbase_customer_group_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['clientbase_customer_group_uuid', 'clientbase_product_uuid']);
        });
    }
};
