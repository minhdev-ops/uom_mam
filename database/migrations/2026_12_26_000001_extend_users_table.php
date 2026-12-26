<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->after('name');
            $table->string('google_id')->nullable()->unique()->after('password');
            $table->string('role', 10)->default('member')->after('google_id');
            $table->timestampTz('phone_verified_at')->nullable()->after('email_verified_at');
            $table->timestampTz('banned_at')->nullable()->after('phone_verified_at');
            $table->timestampTz('terms_accepted_at')->nullable()->after('banned_at');
            $table->string('password')->nullable()->change();
        });

        DB::statement('ALTER TABLE users ALTER COLUMN email_verified_at TYPE timestamptz');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('member','moderator','admin'))");
        DB::statement('CREATE UNIQUE INDEX users_username_lower ON users (lower(username)) WHERE username IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_username_lower');
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'google_id', 'role', 'phone_verified_at', 'banned_at', 'terms_accepted_at']);
        });
    }
};
