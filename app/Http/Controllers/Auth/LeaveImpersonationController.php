<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ends a Super Admin's "sign in as user" session and returns them to the admin panel. */
class LeaveImpersonationController extends Controller
{
    public function __invoke(Request $request)
    {
        $impersonatorId = $request->session()->pull('impersonator_id');
        $admin = $impersonatorId ? User::find($impersonatorId) : null;
        $target = $request->user();

        if (! $admin || ! $admin->isSuperAdmin() || $admin->isBlocked()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('signin');
        }

        ActivityLog::create([
            'user_id' => $admin->id, 'user_name' => $admin->name, 'action' => 'impersonation_ended',
            'model_type' => 'User', 'model_id' => $target?->id,
            'description' => 'Stopped signing in as ' . ($target?->email ?? 'user'), 'ip_address' => $request->ip(),
        ]);

        Auth::guard('web')->login($admin);
        $request->session()->regenerate();

        if ($target?->staffMember) {
            return redirect()->route('admin.staff.show', $target->staffMember->id);
        }

        return redirect()->route('admin.users.show', $target?->id ?? $admin->id);
    }
}
