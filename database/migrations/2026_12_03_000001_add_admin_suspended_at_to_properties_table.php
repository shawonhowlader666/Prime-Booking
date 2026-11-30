<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When an admin takes a listing offline the vendor must not be able to switch it
 * back on from the extranet. This timestamp records that decision; it is cleared
 * only when an admin puts the listing live again.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('properties', 'admin_suspended_at')) {
            return;
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->timestamp('admin_suspended_at')->nullable()->after('rejected_at');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('properties', 'admin_suspended_at')) {
            return;
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('admin_suspended_at');
        });
    }
};
