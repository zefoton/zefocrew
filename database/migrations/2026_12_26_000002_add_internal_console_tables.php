<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 24)->default('operator')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->string('channel', 24)->default('whatsapp')->after('wa_message_id')->index();
        });

        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('template', 32)->default('custom');
            $table->string('base_url', 255);
            $table->text('api_key');
            $table->json('available_models')->nullable();
            $table->string('default_model', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status', 24)->nullable();
            $table->text('last_test_message')->nullable();
            $table->timestamps();
        });

        Schema::create('channel_configs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 32)->unique();
            $table->boolean('is_active')->default(false);
            $table->text('config')->nullable();
            $table->string('last_status', 24)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::table('task_runs', function (Blueprint $table) {
            $table->foreignId('provider_id')->nullable()->after('task_id')->constrained('ai_providers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('task_runs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('provider_id');
        });
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('channel_configs');
        Schema::dropIfExists('ai_providers');
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('channel');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
