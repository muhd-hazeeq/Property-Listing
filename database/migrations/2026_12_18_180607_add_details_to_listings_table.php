<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            // Existing rows need a value, so the two types get defaults.
            // New listings always send both (ListingRequest requires them).
            $table->string('listing_type', 10)->default('sale')->after('user_id')->index();
            $table->string('property_type', 30)->default('condominium')->after('listing_type')->index();
            // Nullable so existing rows are valid; the form requires a title.
            $table->string('title', 120)->nullable()->after('property_type');
            $table->text('description')->nullable()->after('title');
            $table->string('state', 30)->nullable()->after('city')->index();
        });

        // Give existing listings a title, e.g. "3-bedroom property in Ipoh".
        // Done in PHP because string concatenation differs between databases.
        DB::table('listings')->whereNull('title')->orderBy('id')->each(function (object $listing) {
            DB::table('listings')->where('id', $listing->id)->update([
                'title' => "{$listing->beds}-bedroom property in {$listing->city}",
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['listing_type']);
            $table->dropIndex(['property_type']);
            $table->dropIndex(['state']);
            $table->dropColumn(['listing_type', 'property_type', 'title', 'description', 'state']);
        });
    }
};
