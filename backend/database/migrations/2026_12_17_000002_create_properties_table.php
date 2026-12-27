<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('property_type', 32)->index();
            $table->string('listing_type', 16)->index();
            $table->string('status', 24)->default('published')->index();
            $table->decimal('price', 12, 2)->index();
            $table->unsignedTinyInteger('bedrooms')->default(0);
            $table->decimal('bathrooms', 3, 1)->default(1.0);
            $table->unsignedInteger('area_sqft')->nullable();
            $table->string('address');
            $table->string('city', 100)->index();
            $table->string('state', 64)->nullable();
            $table->string('zip_code', 24)->nullable();
            $table->string('image_path')->nullable();
            $table->json('amenities')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
