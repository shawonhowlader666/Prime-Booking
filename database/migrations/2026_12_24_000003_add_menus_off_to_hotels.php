<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Single menus Prime Booking switched off inside a module that is on. Keys of config/pms.php "menus".
        Schema::table('hotels', fn (Blueprint $table) => $table->json('menus_off')->nullable());
    }

    public function down(): void
    {
        Schema::table('hotels', fn (Blueprint $table) => $table->dropColumn('menus_off'));
    }
};
