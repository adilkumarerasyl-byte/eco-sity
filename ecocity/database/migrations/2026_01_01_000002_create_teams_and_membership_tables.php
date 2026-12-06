<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->index();
            $table->text('description')->nullable();
            $table->foreignId('captain_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('disbanded_at')->nullable()->index();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE teams ADD COLUMN active_normalized_name VARCHAR(150) GENERATED ALWAYS AS (CASE WHEN disbanded_at IS NULL THEN LOWER(REGEXP_REPLACE(TRIM(name), '[[:space:]]+', ' ')) ELSE NULL END) STORED");
        DB::statement('ALTER TABLE teams ADD UNIQUE KEY uq_teams_active_name (active_normalized_name)');

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->boolean('is_captain')->default(false);
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable();
            $table->string('leave_reason', 100)->nullable();
            $table->timestamps();
            $table->index(['team_id', 'left_at']);
            $table->index(['user_id', 'left_at']);
        });

        DB::statement('ALTER TABLE team_members ADD COLUMN active_user_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN left_at IS NULL THEN user_id ELSE NULL END) VIRTUAL');
        DB::statement('ALTER TABLE team_members ADD UNIQUE KEY uq_team_members_active_user (active_user_id)');
        DB::statement('ALTER TABLE team_members ADD COLUMN active_captain_team_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN left_at IS NULL AND is_captain = 1 THEN team_id ELSE NULL END) VIRTUAL');
        DB::statement('ALTER TABLE team_members ADD UNIQUE KEY uq_team_members_active_captain (active_captain_team_id)');

        Schema::create('team_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('status', 40)->default('pending');
            $table->text('comment')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('team_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->unsignedInteger('max_uses');
            $table->unsignedInteger('uses_count')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['team_id', 'expires_at']);
        });

        DB::statement('ALTER TABLE team_invitations ADD CONSTRAINT chk_team_invitations_max_uses CHECK (max_uses > 0)');
        DB::statement('ALTER TABLE team_invitations ADD CONSTRAINT chk_team_invitations_uses_count CHECK (uses_count <= max_uses)');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invitations');
        Schema::dropIfExists('team_join_requests');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
