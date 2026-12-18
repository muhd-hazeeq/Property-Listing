<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            // Null = a draft, only visible to its owner. A date = live since
            // then, which is also what "Newest" sorts by.
            $table->timestamp('published_at')->nullable()->index();
        });

        // Every listing that exists today is live: published when created.
        DB::table('listings')->update(['published_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['published_at']);
            $table->dropColumn('published_at');
        });
    }
};
