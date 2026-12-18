<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the columns the listings page filters and sorts by. Without
 * them the database reads every row to find a price range or to sort; with
 * them it can jump to the right place. (listing_type, property_type and
 * state were indexed when they were added.)
 *
 * The keyword search uses LIKE '%word%', which can't use a normal index:
 * at a large scale it would need full-text search instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->index('price');
            $table->index('area');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['price']);
            $table->dropIndex(['area']);
            $table->dropIndex(['created_at']);
        });
    }
};
