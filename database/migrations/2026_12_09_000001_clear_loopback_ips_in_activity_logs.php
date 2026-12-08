<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 127.0.0.1 in the audit log was never a visitor's address: artisan commands wrote it
 * by hand, and on live every web request reached PHP from the local proxy before
 * TrustProxies was set. Those rows have no known IP, so they show "—" instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('activity_logs')->whereIn('ip_address', ['127.0.0.1', '::1'])->update(['ip_address' => null]);
    }

    public function down(): void
    {
        // The wrong value is not restored.
    }
};
