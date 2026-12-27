<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistants', function (Blueprint $table) {
            $table->unsignedInteger('rate_limit_per_minute')->nullable()->after('only_log_tagged');
            $table->unsignedInteger('context_window_messages')->default(6)->after('rate_limit_per_minute');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('permissions')->nullable()->after('is_active');
            $table->unsignedBigInteger('daily_token_limit')->nullable()->after('permissions');
        });

        Schema::table('task_runs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('provider_id')->constrained('users')->nullOnDelete();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 100)->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::table('task_runs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['permissions', 'daily_token_limit']);
        });
        Schema::table('assistants', function (Blueprint $table) {
            $table->dropColumn(['rate_limit_per_minute', 'context_window_messages']);
        });
    }
};
