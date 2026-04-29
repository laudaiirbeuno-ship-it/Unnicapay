<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('street')->nullable()->after('document');
            $table->string('number', 32)->nullable()->after('street');
            $table->string('complement', 128)->nullable()->after('number');
            $table->string('neighborhood', 128)->nullable()->after('complement');
            $table->string('city', 128)->nullable()->after('neighborhood');
            $table->string('state', 2)->nullable()->after('city');
            $table->string('zip_code', 16)->nullable()->after('state');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'street',
                'number',
                'complement',
                'neighborhood',
                'city',
                'state',
                'zip_code',
            ]);
        });
    }
};
