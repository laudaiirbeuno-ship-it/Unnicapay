<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('document', 32)->nullable()->after('phone');
            $table->string('profile_photo_path')->nullable()->after('document');
            $table->string('ui_theme', 16)->default('light')->after('profile_photo_path');
            $table->string('accent_color', 16)->nullable()->after('ui_theme');
            $table->string('white_label_logo_path')->nullable()->after('accent_color');
            $table->string('white_label_name')->nullable()->after('white_label_logo_path');
            $table->boolean('two_factor_enabled')->default(false)->after('white_label_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'document',
                'profile_photo_path',
                'ui_theme',
                'accent_color',
                'white_label_logo_path',
                'white_label_name',
                'two_factor_enabled',
            ]);
        });
    }
};
