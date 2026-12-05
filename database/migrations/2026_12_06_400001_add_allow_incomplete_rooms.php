<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin switch per hotel: its rooms may go on sale without max adults or bed type.
 * Off for every hotel, so the go-live rule stays as it was unless the admin turns it on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->boolean('allow_incomplete_rooms')->default(false)->after('external_rating_url');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('allow_incomplete_rooms');
        });
    }
};
