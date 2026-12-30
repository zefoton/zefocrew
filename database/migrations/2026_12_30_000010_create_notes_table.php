<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180)->nullable();
            $table->string('type', 20)->default('note')->index(); // note | checklist
            $table->text('content')->nullable();
            $table->json('items')->nullable();
            $table->string('color', 24)->default('default');
            $table->boolean('is_pinned')->default(false)->index();
            $table->boolean('is_archived')->default(false)->index();
            $table->string('source', 60)->default('web');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
