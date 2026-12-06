<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150)->index();
            $table->foreignId('direction_id')->constrained('directions')->restrictOnDelete()->cascadeOnUpdate();
            $table->text('description');
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at');
            $table->string('location', 255);
            $table->unsignedInteger('max_participants');
            $table->timestamp('registration_starts_at');
            $table->timestamp('registration_ends_at')->index();
            $table->string('status', 40)->default('draft')->index();
            $table->text('cancellation_reason')->nullable();
            $table->string('image_thumb', 255)->nullable();
            $table->string('image_full', 255)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_max_participants CHECK (max_participants > 0)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_dates CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_reg_dates CHECK (registration_ends_at >= registration_starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_reg_before_start CHECK (registration_ends_at <= starts_at)');

        Schema::create('event_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['event_id', 'created_at']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('status', 50)->default('confirmed');
            $table->unsignedInteger('team_size')->default(0);
            $table->text('exclusion_reason')->nullable();
            $table->timestamp('waitlisted_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['event_id', 'status', 'waitlisted_at']);
            $table->index(['team_id', 'status']);
        });

        DB::statement("ALTER TABLE event_registrations ADD COLUMN active_pair VARCHAR(64) GENERATED ALWAYS AS (CASE WHEN status IN ('confirmed', 'waitlisted') THEN CONCAT(event_id, ':', team_id) ELSE NULL END) VIRTUAL");
        DB::statement('ALTER TABLE event_registrations ADD UNIQUE KEY uq_event_registrations_active (active_pair)');

        Schema::create('event_registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_id')->constrained('event_registrations')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->boolean('attended')->nullable();
            $table->timestamp('marked_at')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();
            $table->unique(['event_registration_id', 'user_id'], 'uq_reg_member_unique');
            $table->index(['user_id', 'attended']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registration_members');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('event_status_histories');
        Schema::dropIfExists('events');
    }
};
