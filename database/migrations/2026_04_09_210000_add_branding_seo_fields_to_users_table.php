<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('favicon_path')->nullable()->after('white_label_logo_path');
            $table->string('server_name', 160)->nullable()->after('favicon_path');
            $table->text('server_description')->nullable()->after('server_name');
            $table->string('seo_title', 255)->nullable()->after('server_description');
            $table->string('seo_description', 512)->nullable()->after('seo_title');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'favicon_path',
                'server_name',
                'server_description',
                'seo_title',
                'seo_description',
            ]);
        });
    }
};
