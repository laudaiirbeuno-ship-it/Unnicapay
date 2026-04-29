<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('collection_sequence', 20)->default('moderada')->after('allow_payment_ted');
            $table->text('collection_message_1')->nullable()->after('collection_sequence');
            $table->text('collection_message_2')->nullable()->after('collection_message_1');
            $table->text('collection_message_3')->nullable()->after('collection_message_2');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'collection_sequence',
                'collection_message_1',
                'collection_message_2',
                'collection_message_3',
            ]);
        });
    }
};

