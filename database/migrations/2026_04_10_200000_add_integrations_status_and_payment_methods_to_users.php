<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('integration_gemini_online')->default(false)->after('google_client_secret');
            $table->boolean('integration_sms_online')->default(false)->after('integration_gemini_online');
            $table->boolean('integration_smtp_online')->default(false)->after('integration_sms_online');
            $table->boolean('integration_whatsapp_online')->default(false)->after('integration_smtp_online');
            $table->boolean('integration_google_online')->default(false)->after('integration_whatsapp_online');

            $table->boolean('allow_payment_pix')->default(true)->after('integration_google_online');
            $table->boolean('allow_payment_cartao')->default(true)->after('allow_payment_pix');
            $table->boolean('allow_payment_boleto')->default(true)->after('allow_payment_cartao');
            $table->boolean('allow_payment_ted')->default(true)->after('allow_payment_boleto');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'integration_gemini_online',
                'integration_sms_online',
                'integration_smtp_online',
                'integration_whatsapp_online',
                'integration_google_online',
                'allow_payment_pix',
                'allow_payment_cartao',
                'allow_payment_boleto',
                'allow_payment_ted',
            ]);
        });
    }
};

