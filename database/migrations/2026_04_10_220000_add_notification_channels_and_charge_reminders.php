<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_charge_whatsapp')->default(false)->after('collection_message_3');
            $table->boolean('notify_charge_sms')->default(false)->after('notify_charge_whatsapp');
            $table->boolean('notify_charge_email')->default(false)->after('notify_charge_sms');
        });

        Schema::table('charges', function (Blueprint $table) {
            $table->unsignedTinyInteger('collection_reminder_stage')->default(0)->after('payment_method');
            $table->timestamp('collection_last_reminder_at')->nullable()->after('collection_reminder_stage');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'notify_charge_whatsapp',
                'notify_charge_sms',
                'notify_charge_email',
            ]);
        });

        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn([
                'collection_reminder_stage',
                'collection_last_reminder_at',
            ]);
        });
    }
};
