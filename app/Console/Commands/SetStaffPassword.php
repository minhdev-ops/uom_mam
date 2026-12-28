<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class SetStaffPassword extends Command
{
    protected $signature = 'uom:set-staff-password {email : Email tài khoản quản trị}';

    protected $description = 'Đặt mật khẩu mạnh cho tài khoản kiểm duyệt viên/quản trị viên (nhập ẩn, không lưu vào lịch sử shell)';

    public function handle(): int
    {
        $user = User::where('email', Str::lower(trim($this->argument('email'))))->first();

        if ($user === null) {
            $this->error('Không tìm thấy tài khoản với email này.');

            return self::FAILURE;
        }

        if (! $user->isStaff()) {
            $this->error('Tài khoản này không phải kiểm duyệt viên hay quản trị viên.');

            return self::FAILURE;
        }

        $password = $this->secret('Mật khẩu mới (tối thiểu 12 ký tự, có hoa/thường/số)');
        $confirm = $this->secret('Nhập lại mật khẩu');

        if ($password !== $confirm) {
            $this->error('Hai lần nhập không khớp.');

            return self::FAILURE;
        }

        $validator = validator(['password' => $password], [
            'password' => ['required', Password::min(12)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
            'password_changed_at' => now(),
        ])->save();

        if (config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $this->info('Đã đặt mật khẩu mới cho '.$user->email.' ('.UserRole::from($user->role->value)->label().'). Mọi phiên cũ đã bị đăng xuất.');

        return self::SUCCESS;
    }
}
