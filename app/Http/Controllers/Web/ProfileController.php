<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** A person's own account. */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('pages.my-profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $changesLogin = $request->input('email') !== $user->email || $request->filled('password');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => 'nullable|string|max:30',
            'about_me' => 'nullable|string|max:1000',
            'current_password' => $changesLogin ? 'required|current_password' : 'nullable',
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $user->fill(collect($data)->only(['name', 'email', 'phone', 'about_me'])->all());
        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        $user->save();
        Auth::setUser($user);

        return back()->with('success', 'Your profile is saved.');
    }
}
