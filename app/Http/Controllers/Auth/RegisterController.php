<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $key = 'register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withInput()->withErrors([
                'email' => "Bạn đăng ký quá nhanh. Thử lại sau {$seconds} giây.",
            ]);
        }

        if ($request->filled('website')) {
            return back()->withInput()->withErrors(['email' => 'Đăng ký không hợp lệ.']);
        }

        $request->merge([
            'username' => \Illuminate\Support\Str::lower(trim((string) $request->input('username'))),
            'email' => \Illuminate\Support\Str::lower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'username.regex' => 'Tên đăng nhập chỉ gồm chữ thường, số và dấu gạch dưới.',
            'username.unique' => 'Tên đăng nhập này đã có người dùng. Chọn tên khác nhé.',
            'email.unique' => 'Email này đã được đăng ký. Hãy đăng nhập hoặc dùng quên mật khẩu.',
            'password.confirmed' => 'Mật khẩu nhập lại chưa khớp.',
        ]);

        if ($this->isDisposableEmail($data['email'])) {
            return back()->withInput()->withErrors(['email' => 'Không hỗ trợ email dùng một lần. Dùng email khác nhé.']);
        }

        RateLimiter::hit($key, 3600);

        try {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'terms_accepted_at' => null,
            ]);
        } catch (\Illuminate\Database\QueryException) {
            return back()->withInput()->withErrors(['email' => 'Email hoặc tên đăng nhập vừa có người dùng. Chọn giá trị khác nhé.']);
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('verification.notice')
            ->with('status', 'Chúng tôi đã gửi email xác minh. Mở email để kích hoạt tài khoản nhé!');
    }

    private function isDisposableEmail(string $email): bool
    {
        $domain = Str::after($email, '@');
        $blocked = ['mailinator.com', 'guerrillamail.com', 'tempmail.com', '10minutemail.com', 'throwawaymail.com', 'yopmail.com'];

        return in_array($domain, $blocked, true);
    }
}
