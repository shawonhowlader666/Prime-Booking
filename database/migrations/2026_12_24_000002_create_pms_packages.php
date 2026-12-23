<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What is sold to hotels: a monthly price and the menus that come with it.
        Schema::create('pms_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('description')->nullable();
            $table->decimal('monthly_fee', 12, 2);
            $table->json('modules');
            $table->json('menus_off'); // single menus that are off inside those modules
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // The hotel keeps its own copy of price and menus, so one hotel can differ from its package.
        Schema::table('pms_hotels', function (Blueprint $table) {
            $table->foreignId('package_id')->nullable()->constrained('pms_packages')->nullOnDelete();
            $table->json('menus_off')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pms_hotels', function (Blueprint $table) {
            $table->dropConstrainedForeignId('package_id');
            $table->dropColumn('menus_off');
        });
        Schema::dropIfExists('pms_packages');
    }
};
