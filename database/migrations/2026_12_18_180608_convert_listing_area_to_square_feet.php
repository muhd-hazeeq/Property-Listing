<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Malaysian listings give floor area in square feet, so `area` now means
 * sq ft instead of m². This converts existing values (1 m² = 10.7639 sq ft).
 * DB::table() is used on purpose: it includes soft-deleted rows, which the
 * Listing model would skip.
 */
return new class extends Migration
{
    private const SQFT_PER_M2 = 10.7639;

    public function up(): void
    {
        DB::table('listings')->update([
            'area' => DB::raw('ROUND(area * '.self::SQFT_PER_M2.')'),
        ]);
    }

    public function down(): void
    {
        DB::table('listings')->update([
            'area' => DB::raw('ROUND(area / '.self::SQFT_PER_M2.')'),
        ]);
    }
};
