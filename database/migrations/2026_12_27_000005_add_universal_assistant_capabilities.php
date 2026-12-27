<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('source_type', 30)->default('text'); // text, markdown, pdf, url
            $table->string('original_filename', 255)->nullable();
            $table->longText('content');
            $table->unsignedInteger('chunk_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('knowledge_documents')->cascadeOnDelete();
            $table->unsignedInteger('chunk_index');
            $table->text('content');
            $table->json('embedding')->nullable();
            $table->unsignedInteger('token_estimate')->default(0);
            $table->timestamps();

            $table->index(['document_id', 'chunk_index']);
        });

        Schema::create('mcp_servers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('transport', 30)->default('http');
            $table->string('endpoint_url', 500);
            $table->string('auth_header_name', 100)->nullable();
            $table->text('auth_token')->nullable();
            $table->json('tools')->nullable();
            $table->json('assigned_agent_ids')->nullable();
            $table->json('assigned_assistant_ids')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_status', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('google_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 190)->nullable();
            $table->json('selected_scopes')->nullable();
            $table->json('granted_scopes')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('needs_reauth')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_connections');
        Schema::dropIfExists('mcp_servers');
        Schema::dropIfExists('knowledge_chunks');
        Schema::dropIfExists('knowledge_documents');
    }
};
