<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin panel sections an "admin" account may open (config/admin-sections.php).
 * NULL means the whole panel, which is what every existing admin keeps.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'admin_sections')) {
                $table->json('admin_sections')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'admin_sections')) {
                $table->dropColumn('admin_sections');
            }
        });
    }
};
