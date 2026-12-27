<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->string('category', 32)->default('villas')->index()->after('property_type');
            $table->unsignedTinyInteger('max_guests')->default(4)->after('bedrooms');
            $table->decimal('rating', 3, 2)->default(4.90)->after('area_sqft');
            $table->unsignedInteger('reviews_count')->default(24)->after('rating');
            $table->string('badge_label', 48)->nullable()->after('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropColumn(['category', 'max_guests', 'rating', 'reviews_count', 'badge_label']);
        });
    }
};
