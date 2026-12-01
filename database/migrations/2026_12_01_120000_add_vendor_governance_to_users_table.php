<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin vendor governance: archive instead of hard delete (bookings, ledger and payouts
 * keep their owner), a time-boxed suspension, and the reason behind the last moderation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'deleted_at')) {
                $table->softDeletes();
            }
            if (! Schema::hasColumn('users', 'suspended_until')) {
                $table->timestamp('suspended_until')->nullable()->index();
            }
            if (! Schema::hasColumn('users', 'moderation_reason')) {
                $table->string('moderation_reason', 500)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['deleted_at', 'suspended_until', 'moderation_reason'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    if ($column === 'suspended_until') {
                        $table->dropIndex(['suspended_until']);
                    }
                    $table->dropColumn($column);
                }
            }
        });
    }
};
