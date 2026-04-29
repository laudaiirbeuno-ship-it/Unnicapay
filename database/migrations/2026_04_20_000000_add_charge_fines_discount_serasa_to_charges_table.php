<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->decimal('fine_percent', 6, 3)->nullable()->after('recurrence_total_cycles');
            $table->decimal('interest_percent_month', 6, 3)->nullable()->after('fine_percent');
            $table->decimal('on_time_discount_percent', 6, 3)->nullable()->after('interest_percent_month');
            $table->boolean('serasa_negativation_enabled')->default(false)->after('on_time_discount_percent');
            $table->unsignedSmallInteger('serasa_negativation_after_days')->default(15)->after('serasa_negativation_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn([
                'fine_percent',
                'interest_percent_month',
                'on_time_discount_percent',
                'serasa_negativation_enabled',
                'serasa_negativation_after_days',
            ]);
        });
    }
};
