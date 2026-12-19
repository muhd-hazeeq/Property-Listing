<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->timestamp('suspended_at')->nullable();
        });

        // Separate from published_at and deleted_at, which belong to the
        // owner: they can't undo a takedown by publishing or restoring.
        Schema::table('listings', function (Blueprint $table) {
            $table->timestamp('removed_at')->nullable();
            $table->string('removal_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn(['removed_at', 'removal_reason']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'suspended_at']);
        });
    }
};
