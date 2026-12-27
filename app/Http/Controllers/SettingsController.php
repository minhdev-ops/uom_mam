<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.index', ['user' => $request->user()]);
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $request->user()->update(['notify_email' => $request->boolean('notify_email')]);

        return back()->with('status', $request->boolean('notify_email')
            ? 'Đã bật thông báo email.'
            : 'Đã tắt thông báo email — bạn sẽ không nhận email khi có bình luận, Fork mới.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Nhập mật khẩu hiện tại để xác nhận.',
            'password.confirmed' => 'Mật khẩu mới nhập lại chưa khớp.',
        ]);

        $user = $request->user();

        if ($user->password === null || ! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        $user->forceFill(['password' => $data['password'], 'remember_token' => \Illuminate\Support\Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return back()->with('status', 'Đã đổi mật khẩu. Lần sau đăng nhập dùng mật khẩu mới nhé.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
            'confirm_delete' => ['accepted'],
        ], [
            'confirm_delete.accepted' => 'Tích vào ô xác nhận xoá tài khoản.',
        ]);

        $user = $request->user();

        if ($user->password === null || ! Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Mật khẩu không đúng.']);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // BR-A4: xoá tài khoản = ẩn danh hoá, giữ nguyên nội dung và cây Fork.
        $user->forceFill([
            'name' => 'Người dùng đã xóa',
            'username' => null,
            'email' => 'deleted-'.$user->id.'-'.bin2hex(random_bytes(4)).'@uom.invalid',
            'password' => null,
            'google_id' => null,
            'notify_email' => false,
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return redirect()->route('feed')->with('status', 'Tài khoản đã được xoá. Nội dung của bạn vẫn được giữ ẩn danh trên Ươm.');
    }
}
