<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform operations: a saved external calendar per room (automatic channel sync),
 * the origin of a blocked night, front-desk check-in / no-show marks, and who answered an inquiry.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            if (! Schema::hasColumn('rooms', 'ical_import_url')) {
                $table->string('ical_import_url', 500)->nullable();
                $table->timestamp('ical_synced_at')->nullable();
                $table->string('ical_sync_message', 255)->nullable();
            }
        });

        Schema::table('room_availabilities', function (Blueprint $table) {
            if (! Schema::hasColumn('room_availabilities', 'source')) {
                $table->string('source', 20)->nullable()->index();
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'checked_in_at')) {
                $table->timestamp('checked_in_at')->nullable();
            }
            if (! Schema::hasColumn('bookings', 'no_show_at')) {
                $table->timestamp('no_show_at')->nullable();
            }
        });

        Schema::table('inquiries', function (Blueprint $table) {
            if (! Schema::hasColumn('inquiries', 'replied_by')) {
                $table->unsignedBigInteger('replied_by')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            foreach (['ical_import_url', 'ical_synced_at', 'ical_sync_message'] as $column) {
                if (Schema::hasColumn('rooms', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('room_availabilities', function (Blueprint $table) {
            if (Schema::hasColumn('room_availabilities', 'source')) {
                $table->dropIndex(['source']);
                $table->dropColumn('source');
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            foreach (['checked_in_at', 'no_show_at'] as $column) {
                if (Schema::hasColumn('bookings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('inquiries', function (Blueprint $table) {
            if (Schema::hasColumn('inquiries', 'replied_by')) {
                $table->dropColumn('replied_by');
            }
        });
    }
};
