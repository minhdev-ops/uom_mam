<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffPasswordController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()?->isStaff() && ! $request->user()->isBanned(), 403);

        return view('mod.password', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isStaff() && ! $user->isBanned(), 403);

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->uncompromised()],
        ], [
            'current_password.required' => 'Nhập mật khẩu hiện tại để xác nhận.',
            'password.min' => 'Mật khẩu quản trị phải từ 12 ký tự trở lên.',
            'password.mixed' => 'Mật khẩu quản trị cần có cả chữ hoa và chữ thường.',
            'password.numbers' => 'Mật khẩu quản trị cần có ít nhất một chữ số.',
            'password.uncompromised' => 'Mật khẩu này đã lộ trong dữ liệu rò rỉ. Chọn mật khẩu khác.',
            'password.confirmed' => 'Mật khẩu nhập lại chưa khớp.',
        ]);

        if ($user->password === null || ! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Mật khẩu mới phải khác mật khẩu hiện tại.']);
        }

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
            'password_changed_at' => now(),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('status', 'Đã đổi mật khẩu quản trị. Các phiên đăng nhập khác đã bị đăng xuất.');
    }
}
