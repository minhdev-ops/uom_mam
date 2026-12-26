<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Đăng nhập Google chưa được cấu hình. Dùng email và mật khẩu nhé.',
            ]);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => 'Không đăng nhập được bằng Google. Thử lại nhé.',
            ]);
        }

        $user = User::where('google_id', $google->getId())->first()
            ?? User::where('email', Str::lower($google->getEmail()))->first();

        if ($user !== null) {
            if ($user->google_id === null) {
                $user->forceFill(['google_id' => $google->getId()])->save();
            }
            if ($user->banned_at !== null) {
                return redirect()->route('login')->withErrors(['email' => 'Tài khoản này đang bị khoá.']);
            }
        } else {
            $username = $this->uniqueUsername($google->getEmail() ?: $google->getId());

            $user = User::forceCreate([
                'name' => $google->getName() ?: 'Người dùng Google',
                'username' => $username,
                'email' => Str::lower($google->getEmail()),
                'google_id' => $google->getId(),
                'password' => null,
                'role' => \App\Enums\UserRole::Member,
                'email_verified_at' => now(),
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('feed'));
    }

    private function uniqueUsername(string $email): string
    {
        $base = Str::limit(Str::slug(Str::before($email, '@'), '_'), 24, '') ?: 'uom_user';
        $base = Str::lower(preg_replace('/[^a-z0-9_]/', '_', $base));
        $candidate = $base;
        $i = 1;

        while (User::whereRaw('lower(username) = ?', [$candidate])->exists()) {
            $candidate = substr($base, 0, 24).'_'.$i++;
        }

        return $candidate;
    }
}
