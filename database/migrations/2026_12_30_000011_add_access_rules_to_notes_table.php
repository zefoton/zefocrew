<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->string('owner_sender_id', 120)->nullable()->after('created_by')->index();
            $table->json('access_rules')->nullable()->after('owner_sender_id');
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropColumn(['owner_sender_id', 'access_rules']);
        });
    }
};
