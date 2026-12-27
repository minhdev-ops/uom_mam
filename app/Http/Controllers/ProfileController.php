<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_]+$/'],
            'bio' => ['nullable', 'string', 'max:300'],
        ], [
            'name.required' => 'Nhập tên hiển thị của bạn.',
            'name.min' => 'Tên hiển thị phải từ 2 ký tự trở lên.',
            'username.regex' => 'Tên đăng nhập chỉ gồm chữ thường, số và dấu gạch dưới.',
            'username.unique' => 'Tên đăng nhập này đã có người dùng. Chọn tên khác nhé.',
        ]);

        $exists = \App\Models\User::query()
            ->whereRaw('lower(username) = ?', [$data['username']])
            ->where('id', '!=', $user->id)
            ->exists();

        if ($exists) {
            return back()->withInput()->withErrors(['username' => 'Tên đăng nhập này đã có người dùng. Chọn tên khác nhé.']);
        }

        try {
            $user->update([
                'name' => trim($data['name']),
                'username' => $data['username'],
                'bio' => $data['bio'] ?? null,
            ]);
        } catch (\Illuminate\Database\QueryException) {
            return back()->withInput()->withErrors(['username' => 'Tên đăng nhập này đã có người dùng. Chọn tên khác nhé.']);
        }

        return redirect()->route('profile.edit')->with('status', 'Đã cập nhật hồ sơ của bạn.');
    }
}
