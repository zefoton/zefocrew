<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->nullable()->constrained('ai_providers')->cascadeOnDelete();
            $table->string('model_id', 160);
            $table->string('display_name', 160);
            $table->string('category', 40)->default('general');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['provider_id', 'model_id']);
        });

        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('role_title', 160);
            $table->string('division', 40)->default('custom');
            $table->foreignId('parent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('ai_model_id')->nullable()->constrained('ai_models')->nullOnDelete();
            $table->text('system_prompt')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Simplify user roles to strictly 'admin' and 'user'
        DB::table('users')->whereIn('role', ['founder', 'admin'])->update(['role' => 'admin']);
        DB::table('users')->whereNotIn('role', ['admin', 'user'])->update(['role' => 'user']);
    }

    public function down(): void
    {
        Schema::dropIfExists('agents');
        Schema::dropIfExists('ai_models');
    }
};
