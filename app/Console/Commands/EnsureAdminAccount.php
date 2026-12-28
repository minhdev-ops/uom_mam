<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class EnsureAdminAccount extends Command
{
    protected $signature = 'uom:ensure-admin';

    protected $description = 'Tạo tài khoản quản trị đầu tiên từ ADMIN_EMAIL/ADMIN_PASSWORD (chỉ khi chưa tồn tại)';

    public function handle(): int
    {
        $email = Str::lower(trim((string) env('ADMIN_EMAIL')));
        $password = (string) env('ADMIN_PASSWORD');

        if ($email === '' || $password === '') {
            $this->line('Không có ADMIN_EMAIL/ADMIN_PASSWORD — bỏ qua.');

            return self::SUCCESS;
        }

        if (User::where('email', $email)->exists()) {
            $this->line('Tài khoản '.$email.' đã tồn tại — không ghi đè mật khẩu.');

            return self::SUCCESS;
        }

        $validator = validator(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', Password::min(12)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            $this->error('Không tạo tài khoản quản trị — kiểm tra ADMIN_EMAIL/ADMIN_PASSWORD trong .env.');

            return self::FAILURE;
        }

        $username = Str::limit(preg_replace('/[^a-z0-9_]/', '_', Str::before($email, '@')), 24, '');

        while (User::whereRaw('lower(username) = ?', [$username])->exists()) {
            $username = Str::limit(Str::before($username, '_'), 20, '').'_'.Str::lower(Str::random(4));
        }

        $admin = User::forceCreate([
            'name' => 'Quản trị viên',
            'username' => $username ?: 'admin',
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'terms_accepted_at' => now(),
            'password_changed_at' => now(),
        ]);

        $this->info('Đã tạo tài khoản quản trị '.$admin->email.' ('.$admin->username.').');

        if (app()->environment('production')) {
            $this->warn('Nên xoá ADMIN_PASSWORD khỏi .env sau lần deploy đầu tiên.');
        }

        return self::SUCCESS;
    }
}
