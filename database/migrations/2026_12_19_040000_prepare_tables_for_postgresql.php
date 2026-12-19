<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Foreign keys don't get an index on PostgreSQL or SQLite (MySQL adds one
    // itself). Without it, "my listings" or deleting a user reads whole tables.
    private const INDEXES = [
        'listings' => ['user_id'],
        'enquiries' => ['listing_id', 'sender_id'],
        'favourites' => ['listing_id'], // user_id is first in its unique index
        'saved_searches' => ['user_id'],
    ];

    public function up(): void
    {
        // PostgreSQL's smallint ends at 32,767, but the form allows 50,000
        // sq ft. SQLite has one integer size, so nothing to change there, and
        // skipping it avoids rebuilding the table.
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('listings', function (Blueprint $table) {
                $table->unsignedInteger('area')->change();
            });
        }

        foreach (self::INDEXES as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $table->index($column);
                }
            });
        }
    }

    // "area" stays an integer: going back could fail on large values.
    public function down(): void
    {
        foreach (self::INDEXES as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $table->dropIndex([$column]);
                }
            });
        }
    }
};
