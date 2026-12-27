<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ideas', function (Blueprint $table) {
            $table->boolean('is_anonymous')->default(false);
        });

        DB::statement('ALTER TABLE ideas DROP CONSTRAINT ideas_state_check');
        DB::statement("ALTER TABLE ideas ADD CONSTRAINT ideas_state_check CHECK (state IN ('draft','pending','published','hidden','deleted'))");

        DB::statement('ALTER TABLE ideas DROP CONSTRAINT published_complete');
        DB::statement("ALTER TABLE ideas ADD CONSTRAINT published_complete CHECK (
            state NOT IN ('pending','published') OR (title IS NOT NULL AND problem IS NOT NULL
            AND solution IS NOT NULL AND audience IS NOT NULL AND published_at IS NOT NULL))");

        DB::statement("CREATE INDEX ideas_pending ON ideas (updated_at DESC) WHERE state = 'pending'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS ideas_pending');
        DB::statement('ALTER TABLE ideas DROP CONSTRAINT published_complete');
        DB::statement("ALTER TABLE ideas ADD CONSTRAINT published_complete CHECK (
            state <> 'published' OR (title IS NOT NULL AND problem IS NOT NULL
            AND solution IS NOT NULL AND audience IS NOT NULL AND published_at IS NOT NULL))");
        DB::statement('ALTER TABLE ideas DROP CONSTRAINT ideas_state_check');
        DB::statement("ALTER TABLE ideas ADD CONSTRAINT ideas_state_check CHECK (state IN ('draft','published','hidden','deleted'))");

        Schema::table('ideas', function (Blueprint $table) {
            $table->dropColumn('is_anonymous');
        });
    }
};
