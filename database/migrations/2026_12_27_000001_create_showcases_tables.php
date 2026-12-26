<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showcases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 100);
            $table->string('slug', 120);
            $table->text('description');
            $table->string('platform', 10);
            $table->string('url', 500);
            $table->string('state', 10)->default('published');
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE showcases ADD CONSTRAINT showcases_platform_check CHECK (platform IN ('web','mobile','khac'))");
        DB::statement("ALTER TABLE showcases ADD CONSTRAINT showcases_state_check CHECK (state IN ('published','hidden'))");
        DB::statement('CREATE INDEX showcases_feed ON showcases (state, published_at DESC, id DESC)');

        Schema::create('showcase_screenshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('showcase_id')->constrained('showcases')->cascadeOnDelete();
            $table->string('path', 255);
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        DB::statement('ALTER TABLE reports ADD COLUMN showcase_id bigint NULL REFERENCES showcases(id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE reports DROP CONSTRAINT reports_one_target');
        DB::statement('ALTER TABLE reports ADD CONSTRAINT reports_one_target CHECK (num_nonnulls(idea_id, comment_id, showcase_id) = 1)');
        DB::statement('CREATE UNIQUE INDEX reports_unique_showcase ON reports (reporter_id, showcase_id) WHERE showcase_id IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS reports_unique_showcase');
        DB::statement('ALTER TABLE reports DROP CONSTRAINT IF EXISTS reports_one_target');
        DB::statement('ALTER TABLE reports DROP COLUMN IF EXISTS showcase_id');
        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_one_target CHECK ((idea_id IS NULL) <> (comment_id IS NULL))");
        Schema::dropIfExists('showcase_screenshots');
        Schema::dropIfExists('showcases');
    }
};
