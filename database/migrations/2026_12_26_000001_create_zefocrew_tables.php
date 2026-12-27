<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('wa_message_id')->unique();
            $table->enum('direction', ['in', 'out']);
            $table->string('sender_number', 32)->index();
            $table->string('recipient_number', 32)->nullable();
            $table->text('body');
            $table->json('metadata')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('task_number', 24)->unique();
            $table->string('command_type', 32)->index();
            $table->string('division', 24)->index();
            $table->string('title', 255);
            $table->text('prompt');
            $table->string('status', 32)->default('queued')->index();
            $table->longText('result')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('deadline_at')->nullable()->index();
            $table->unsignedInteger('steps_used')->default(0);
            $table->unsignedInteger('max_steps')->default(15);
            $table->timestamps();
        });

        Schema::create('task_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->string('division', 24);
            $table->string('model', 100)->index();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('status', 24)->default('success');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->unsignedTinyInteger('round');
            $table->string('reviewer_division', 24);
            $table->string('reviewer_model', 100);
            $table->enum('verdict', ['LOLOS', 'REVISI']);
            $table->text('notes');
            $table->timestamps();
        });

        Schema::create('memories', function (Blueprint $table) {
            $table->id();
            $table->string('category', 32)->index();
            $table->string('key', 120)->index();
            $table->text('content');
            $table->string('source', 64)->default('whatsapp');
            $table->timestamps();
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('company', 160)->nullable();
            $table->string('contact', 160)->nullable();
            $table->string('status', 32)->default('new')->index();
            $table->text('business_profile')->nullable();
            $table->text('draft_offer')->nullable();
            $table->timestamp('next_follow_up_at')->nullable()->index();
            $table->timestamp('last_contacted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('type', 32)->default('custom_cron');
            $table->string('cron_expression', 64);
            $table->text('prompt');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->string('approval_code', 16)->unique();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->string('action_type', 64);
            $table->string('target', 160);
            $table->json('payload')->nullable();
            $table->string('payload_hash', 64);
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('expires_at')->index();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->text('execution_output')->nullable();
            $table->timestamps();
        });

        Schema::create('server_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64)->unique();
            $table->string('host', 120)->nullable();
            $table->string('token_hash', 64)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('server_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('node_name', 64)->index();
            $table->decimal('cpu_percent', 5, 2)->default(0);
            $table->decimal('ram_percent', 5, 2)->default(0);
            $table->decimal('disk_percent', 5, 2)->default(0);
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->integer('ssl_days_remaining')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_metrics');
        Schema::dropIfExists('server_nodes');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('memories');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('task_runs');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('messages');
    }
};
