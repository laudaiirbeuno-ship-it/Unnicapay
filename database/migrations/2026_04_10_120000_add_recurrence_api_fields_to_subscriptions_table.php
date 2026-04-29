<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('recurrence_frequency', 32)->nullable()->after('status');
            $table->unsignedSmallInteger('total_cycles')->nullable()->after('recurrence_frequency');
            $table->unsignedTinyInteger('due_day')->nullable()->after('total_cycles');
            $table->string('clientbase_recurrence_uuid', 64)->nullable()->after('due_day')->index();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'recurrence_frequency',
                'total_cycles',
                'due_day',
                'clientbase_recurrence_uuid',
            ]);
        });
    }
};
