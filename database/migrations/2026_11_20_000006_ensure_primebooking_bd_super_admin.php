<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $superAdminEmail = 'admin.primebooking.bd@gmail.com';
        // Never a password from source code: a fresh install gets an unguessable one,
        // to be replaced with `php artisan users:set-password <email>`.
        $strongPassword  = Hash::make(Str::random(48));

        // Demote any old test accounts so there is ONLY ONE single Super Admin
        User::withoutGlobalScopes()->whereIn('email', [
            'primebooking.bd@gmail.com',
            'admin@primebooking.bd.com',
            'admin@primeaviation.com',
        ])->update(['role' => 'customer']);

        // Ensure ONLY admin.primebooking.bd@gmail.com is the master Super Admin
        $user = User::withoutGlobalScopes()->where('email', $superAdminEmail)->first();
        if ($user) {
            $user->update([
                // An existing account keeps its own password and status.
                'role'              => 'super_admin',
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
        } else {
            User::withoutGlobalScopes()->create([
                'name'              => 'Prime Booking Super Admin',
                'email'             => $superAdminEmail,
                'password'          => $strongPassword,
                'role'              => 'super_admin',
                'status'            => 'active',
                'email_verified_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe keep admin accounts
    }
};
