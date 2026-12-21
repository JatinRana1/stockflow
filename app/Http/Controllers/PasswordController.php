<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|string|email|max:255']);
        Password::sendResetLink($data + ['is_active' => true]);

        return back()->with('status', 'If your account is active, check your email for a reset link.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => 'required|string|email|max:255',
            'token' => 'required|string',
            'password' => 'required|string|confirmed|min:12|max:72',
        ]);

        $status = Password::reset($data + ['is_active' => true], function (User $user, string $password): void {
            DB::transaction(function () use ($user, $password): void {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
                $user->tokens()->delete();
            });
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __('passwords.token')]);
        }

        return to_route('login')->with('status', __($status));
    }
}
