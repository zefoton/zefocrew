<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('assistant_id')->nullable()->after('prompt');
            $table->string('target_channel', 32)->nullable()->after('assistant_id');
            $table->string('target_id', 120)->nullable()->after('target_channel');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('assistant_id')->nullable()->after('division');
            $table->string('target_channel', 32)->nullable()->after('assistant_id');
            $table->string('target_id', 120)->nullable()->after('target_channel');
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['assistant_id', 'target_channel', 'target_id']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['assistant_id', 'target_channel', 'target_id']);
        });
    }
};
