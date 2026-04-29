<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('clientbase_api_token')->nullable()->after('integration_google_online');
            $table->boolean('integration_clientbase_enabled')->default(false)->after('clientbase_api_token');
            $table->boolean('integration_clientbase_online')->default(false)->after('integration_clientbase_enabled');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->string('clientbase_uuid', 64)->nullable()->after('zip_code');
        });

        Schema::table('charges', function (Blueprint $table) {
            $table->string('clientbase_product_link_uuid', 64)->nullable()->after('payment_method');
            $table->text('clientbase_checkout_url')->nullable()->after('clientbase_product_link_uuid');
            $table->string('charge_kind', 16)->default('unica')->after('clientbase_checkout_url');
            $table->string('recurrence_frequency', 32)->nullable()->after('charge_kind');
            $table->unsignedSmallInteger('recurrence_total_cycles')->nullable()->after('recurrence_frequency');
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn([
                'clientbase_product_link_uuid',
                'clientbase_checkout_url',
                'charge_kind',
                'recurrence_frequency',
                'recurrence_total_cycles',
            ]);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('clientbase_uuid');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'clientbase_api_token',
                'integration_clientbase_enabled',
                'integration_clientbase_online',
            ]);
        });
    }
};
