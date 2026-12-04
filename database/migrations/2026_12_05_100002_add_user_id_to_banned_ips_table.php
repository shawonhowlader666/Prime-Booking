<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Banning an account also blocks its last known address, and lifting the ban removes
 * that block again. Both look the block up by the account, which needs this column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banned_ips', function (Blueprint $table) {
            if (! Schema::hasColumn('banned_ips', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('banned_ips', function (Blueprint $table) {
            if (Schema::hasColumn('banned_ips', 'user_id')) {
                $table->dropIndex(['user_id']);
                $table->dropColumn('user_id');
            }
        });
    }
};
