<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            'Công nghệ', 'Giáo dục', 'Sức khoẻ', 'Môi trường',
            'Nông nghiệp', 'Tài chính', 'Giải trí', 'Tiện ích',
        ];

        foreach ($tags as $name) {
            Tag::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            );
        }

        if (! app()->environment(['local', 'development', 'testing'])) {
            return;
        }

        $accounts = [
            ['name' => 'Quản trị viên', 'username' => 'admin', 'email' => 'admin@uom.test', 'role' => UserRole::Admin],
            ['name' => 'Kiểm duyệt viên', 'username' => 'moderator', 'email' => 'mod@uom.test', 'role' => UserRole::Moderator],
            ['name' => 'Thành viên A', 'username' => 'member', 'email' => 'member@uom.test', 'role' => UserRole::Member],
            ['name' => 'Thành viên B', 'username' => 'member2', 'email' => 'member2@uom.test', 'role' => UserRole::Member],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'username' => $account['username'],
                    'password' => 'password',
                    'role' => $account['role'],
                    'email_verified_at' => now(),
                    'terms_accepted_at' => now(),
                ]
            );
        }

        $this->call(DemoDataSeeder::class);
    }
}
