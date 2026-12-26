<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ideas', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->uuid('client_token')->nullable();
            $table->string('title', 100)->nullable();
            $table->string('slug', 120)->nullable();
            $table->text('problem')->nullable();
            $table->text('solution')->nullable();
            $table->text('audience')->nullable();
            $table->string('state', 10)->default('draft');
            $table->string('progress_status', 20)->default('seeking_feedback');
            $table->string('product_url', 500)->nullable();
            $table->integer('content_version')->default(0);
            $table->integer('lock_version')->default(0);
            $table->char('content_hash', 64)->nullable();
            $table->text('search_text')->nullable();
            $table->integer('need_count')->default(0);
            $table->integer('feasible_count')->default(0);
            $table->integer('pay_count')->default(0);
            $table->integer('comment_count')->default(0);
            $table->integer('fork_count')->default(0);
            $table->integer('hot_score')->default(0);
            $table->foreignId('duplicate_of_id')->nullable()->constrained('ideas')->nullOnDelete();
            $table->boolean('comments_locked')->default(false);
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('deleted_at')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE ideas ADD CONSTRAINT ideas_state_check CHECK (state IN ('draft','published','hidden','deleted'))");
        DB::statement("ALTER TABLE ideas ADD CONSTRAINT ideas_progress_status_check CHECK (progress_status IN ('seeking_feedback','claimed','shipped'))");
        DB::statement("ALTER TABLE ideas ADD CONSTRAINT published_complete CHECK (
            state <> 'published' OR (title IS NOT NULL AND problem IS NOT NULL
            AND solution IS NOT NULL AND audience IS NOT NULL AND published_at IS NOT NULL))");
        DB::statement("ALTER TABLE ideas ADD CONSTRAINT shipped_has_url CHECK (
            progress_status <> 'shipped' OR product_url IS NOT NULL)");

        DB::statement('CREATE INDEX ideas_new ON ideas (published_at DESC, id DESC) WHERE state = \'published\'');
        DB::statement('CREATE INDEX ideas_pay ON ideas (pay_count DESC, published_at DESC, id DESC) WHERE state = \'published\'');
        DB::statement('CREATE INDEX ideas_hot ON ideas (hot_score DESC, published_at DESC, id DESC) WHERE state = \'published\'');
        DB::statement('CREATE INDEX ideas_trgm ON ideas USING gin (search_text gin_trgm_ops)');
        DB::statement('CREATE UNIQUE INDEX ideas_no_repost ON ideas (author_id, content_hash) WHERE state = \'published\'');
        DB::statement('CREATE UNIQUE INDEX ideas_client ON ideas (author_id, client_token)');

        Schema::create('idea_tags', function (Blueprint $table) {
            $table->foreignId('idea_id')->constrained('ideas')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->primary(['idea_id', 'tag_id']);
        });

        Schema::create('idea_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idea_id')->constrained('ideas')->cascadeOnDelete();
            $table->integer('version');
            $table->string('title', 100)->nullable();
            $table->text('problem')->nullable();
            $table->text('solution')->nullable();
            $table->text('audience')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['idea_id', 'version']);
        });

        Schema::create('idea_forks', function (Blueprint $table) {
            $table->foreignId('child_idea_id')->primary()->constrained('ideas')->cascadeOnDelete();
            $table->foreignId('parent_idea_id')->constrained('ideas')->restrictOnDelete();
            $table->foreignId('root_idea_id')->constrained('ideas')->restrictOnDelete();
            $table->foreignId('source_revision_id')->constrained('idea_revisions')->restrictOnDelete();
            $table->foreignId('forked_by')->constrained('users')->restrictOnDelete();
            $table->smallInteger('depth');
            $table->string('change_summary', 300)->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement('ALTER TABLE idea_forks ADD CONSTRAINT fork_depth_check CHECK (depth BETWEEN 1 AND 10)');
        DB::statement('CREATE UNIQUE INDEX one_fork_draft ON idea_forks (parent_idea_id, forked_by) WHERE published_at IS NULL');
        DB::statement('CREATE INDEX forks_root ON idea_forks (root_idea_id)');

        Schema::create('votes', function (Blueprint $table) {
            $table->foreignId('idea_id')->constrained('ideas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('criterion', 10);
            $table->integer('content_version')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['idea_id', 'user_id', 'criterion']);
        });

        DB::statement("ALTER TABLE votes ADD CONSTRAINT votes_criterion_check CHECK (criterion IN ('need','feasible','pay'))");

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idea_id')->constrained('ideas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->string('type', 10)->nullable();
            $table->text('body');
            $table->uuid('client_token')->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampTz('edited_at')->nullable();
            $table->timestampTz('hidden_at')->nullable();
            $table->timestampTz('deleted_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement("ALTER TABLE comments ADD CONSTRAINT comments_type_check CHECK (type IS NULL OR type IN ('suggestion','flaw'))");
        DB::statement("ALTER TABLE comments ADD CONSTRAINT root_has_type CHECK (parent_id IS NOT NULL OR type IS NOT NULL)");
        DB::statement('CREATE UNIQUE INDEX comments_client ON comments (user_id, client_token) WHERE client_token IS NOT NULL');
        DB::statement('CREATE INDEX comments_thread ON comments (idea_id, parent_id, created_at)');

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('idea_id')->nullable()->constrained('ideas')->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->string('reason', 50);
            $table->text('note')->nullable();
            $table->string('status', 10)->default('open');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_status_check CHECK (status IN ('open','resolved','dismissed'))");
        DB::statement('ALTER TABLE reports ADD CONSTRAINT reports_one_target CHECK ((idea_id IS NULL) <> (comment_id IS NULL))');
        DB::statement('CREATE UNIQUE INDEX reports_unique_idea ON reports (reporter_id, idea_id) WHERE idea_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX reports_unique_comment ON reports (reporter_id, comment_id) WHERE comment_id IS NOT NULL');

        Schema::create('moderation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('target_type', 20);
            $table->unsignedBigInteger('target_id');
            $table->text('reason')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_logs');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('votes');
        Schema::dropIfExists('idea_forks');
        Schema::dropIfExists('idea_revisions');
        Schema::dropIfExists('idea_tags');
        Schema::dropIfExists('ideas');
        Schema::dropIfExists('tags');
    }
};
