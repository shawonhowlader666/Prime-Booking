<?php

use App\Services\AccountingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The vendor list held names only; from now on every row belongs to the account that signs in. */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->unique()->after('id');
            $table->json('menus_off')->nullable();
            $table->softDeletes()->index();
        });

        $rate = AccountingService::defaultCommissionRate();
        foreach (DB::table('users')->where('role', 'vendor')->whereNull('deleted_at')->orderBy('id')->get(['id', 'name', 'email', 'phone', 'created_at']) as $user) {
            if (! $user->email || DB::table('tenants')->where('email', $user->email)->whereNull('user_id')->update(['user_id' => $user->id])) {
                continue;
            }
            DB::table('tenants')->insert([
                'user_id' => $user->id, 'name' => $user->name, 'owner_name' => $user->name, 'email' => $user->email, 'phone' => $user->phone,
                'commission_rate' => $rate, 'created_at' => $user->created_at, 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropSoftDeletes();
            $table->dropColumn(['user_id', 'menus_off']);
        });
    }
};
