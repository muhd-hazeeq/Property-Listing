<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listing_images', function (Blueprint $table) {
            // Photo order within a listing; the lowest is the cover photo.
            $table->unsignedInteger('position')->default(0)->after('listing_id');
            // Smaller WebP copies made after upload. Null until they are
            // ready (or if making them failed): the original is used then.
            $table->string('card_path')->nullable()->after('path');
            $table->string('large_path')->nullable()->after('card_path');

            $table->index(['listing_id', 'position']);
        });

        // Existing photos keep the order they were uploaded in.
        DB::table('listing_images')->orderBy('id')->get(['id', 'listing_id'])
            ->groupBy('listing_id')
            ->each(fn ($images) => $images->values()->each(
                fn ($image, $index) => DB::table('listing_images')->where('id', $image->id)->update(['position' => $index]),
            ));
    }

    public function down(): void
    {
        Schema::table('listing_images', function (Blueprint $table) {
            $table->dropIndex(['listing_id', 'position']);
            $table->dropColumn(['position', 'card_path', 'large_path']);
        });
    }
};
