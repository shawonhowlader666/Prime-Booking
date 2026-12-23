<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The web address a hotel uses for its PMS, like hotelpospbilash.com.
        Schema::table('pms_hotels', fn (Blueprint $table) => $table->string('domain', 191)->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('pms_hotels', function (Blueprint $table) {
            $table->dropUnique(['domain']);
            $table->dropColumn('domain');
        });
    }
};
