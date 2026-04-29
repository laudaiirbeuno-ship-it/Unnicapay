<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('gemini_api_key')->nullable()->after('documentation_submitted_at');

            $table->text('smsmarket_api_key')->nullable()->after('gemini_api_key');
            $table->string('smsmarket_sender', 32)->nullable()->after('smsmarket_api_key');

            $table->string('smtp_host')->nullable()->after('smsmarket_sender');
            $table->unsignedSmallInteger('smtp_port')->nullable()->after('smtp_host');
            $table->string('smtp_encryption', 16)->nullable()->after('smtp_port');
            $table->string('smtp_username')->nullable()->after('smtp_encryption');
            $table->text('smtp_password')->nullable()->after('smtp_username');
            $table->string('smtp_from_email')->nullable()->after('smtp_password');
            $table->string('smtp_from_name')->nullable()->after('smtp_from_email');

            $table->string('whatsapp_session_name', 120)->nullable()->after('smtp_from_name');
            $table->timestamp('whatsapp_connected_at')->nullable()->after('whatsapp_session_name');

            $table->boolean('google_oauth_enabled')->default(false)->after('whatsapp_connected_at');
            $table->text('google_client_id')->nullable()->after('google_oauth_enabled');
            $table->text('google_client_secret')->nullable()->after('google_client_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'gemini_api_key',
                'smsmarket_api_key',
                'smsmarket_sender',
                'smtp_host',
                'smtp_port',
                'smtp_encryption',
                'smtp_username',
                'smtp_password',
                'smtp_from_email',
                'smtp_from_name',
                'whatsapp_session_name',
                'whatsapp_connected_at',
                'google_oauth_enabled',
                'google_client_id',
                'google_client_secret',
            ]);
        });
    }
};

