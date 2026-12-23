<?php

namespace App\Console\Commands;

use App\Models\RoomHold;
use App\Models\SupportLogin;
use App\Models\SyncEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneOldRecordsCommand extends Command
{
    protected $signature = 'pms:prune';

    protected $description = 'Remove expired holds and old technical records. Business records are never touched.';

    public function handle(): int
    {
        RoomHold::withoutGlobalScopes()->where('expires_at', '<', now()->subDay())->delete();
        SyncEvent::withoutGlobalScopes()->where('created_at', '<', now()->subDays(30))->delete();
        SupportLogin::where('expires_at', '<', now()->subDay())->whereNull('used_at')->delete();
        DB::table('platform_requests')->where('created_at', '<', now()->subDays(7))->delete();
        DB::table('audit_logs')->where('entity_type', 'HTTP_REQUEST')->where('created_at', '<', now()->subDays(90))->delete();

        return self::SUCCESS;
    }
}
