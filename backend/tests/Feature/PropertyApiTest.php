<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_api_returns_only_published_properties(): void
    {
        Property::factory()->create([
            'title' => 'Published Skyline Loft',
            'status' => 'published',
            'listing_type' => 'rent',
            'city' => 'Seattle',
            'price' => 2900,
        ]);

        Property::factory()->create([
            'title' => 'Hidden Draft Home',
            'status' => 'draft',
            'listing_type' => 'sale',
            'city' => 'Seattle',
            'price' => 650000,
        ]);

        $response = $this->getJson('/api/properties');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Published Skyline Loft')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_public_api_filters_properties_by_type_and_price(): void
    {
        Property::factory()->create([
            'title' => 'Affordable Studio',
            'listing_type' => 'rent',
            'property_type' => 'apartment',
            'price' => 1800,
            'bedrooms' => 1,
        ]);

        Property::factory()->create([
            'title' => 'Luxury Villa',
            'listing_type' => 'sale',
            'property_type' => 'house',
            'price' => 1200000,
            'bedrooms' => 4,
        ]);

        $this->getJson('/api/properties?listing_type=rent&max_price=2000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Affordable Studio');
    }

    public function test_public_api_shows_single_published_property_by_slug(): void
    {
        $property = Property::factory()->create([
            'title' => 'Harbor Crest Condo',
            'status' => 'published',
        ]);

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.title', 'Harbor Crest Condo')
            ->assertJsonPath('data.slug', $property->slug);
    }

    public function test_public_api_returns_404_for_draft_property_detail(): void
    {
        $draft = Property::factory()->create([
            'title' => 'Private Draft',
            'status' => 'draft',
        ]);

        $this->getJson('/api/properties/'.$draft->slug)->assertNotFound();
    }

    public function test_public_api_submits_inquiry_for_published_property(): void
    {
        $property = Property::factory()->create(['status' => 'published']);

        $response = $this->postJson('/api/inquiries', [
            'property_id' => $property->id,
            'name' => 'Samira Patel',
            'email' => 'samira@example.com',
            'phone' => '555-0123',
            'message' => 'Could I schedule a tour sometime early next week?',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.property_id', $property->id)
            ->assertJsonPath('data.status', 'new');

        $this->assertDatabaseHas('inquiries', [
            'property_id' => $property->id,
            'email' => 'samira@example.com',
            'status' => 'new',
        ]);
        $this->assertSame(1, Inquiry::count());
    }

    public function test_public_stats_endpoint_counts_published_listings(): void
    {
        Property::factory()->create(['status' => 'published', 'listing_type' => 'rent', 'city' => 'Austin']);
        Property::factory()->create(['status' => 'published', 'listing_type' => 'sale', 'city' => 'Denver']);
        Property::factory()->create(['status' => 'draft', 'listing_type' => 'sale', 'city' => 'Miami']);

        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJson([
                'total_listings' => 2,
                'for_rent' => 1,
                'for_sale' => 1,
                'cities_count' => 2,
            ]);
    }
}
