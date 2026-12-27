<?php

namespace Database\Factories;

use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        $listingType = fake()->randomElement(array_keys(Property::LISTING_TYPES));
        $propertyType = fake()->randomElement(array_keys(Property::PROPERTY_TYPES));
        $price = $listingType === 'rent'
            ? fake()->numberBetween(1400, 6500)
            : fake()->numberBetween(280000, 1450000);

        return [
            'title' => fake()->streetName().' '.Property::PROPERTY_TYPES[$propertyType],
            'description' => fake()->paragraphs(2, true),
            'property_type' => $propertyType,
            'category' => fake()->randomElement(array_keys(Property::CATEGORIES)),
            'listing_type' => $listingType,
            'status' => 'published',
            'price' => $price,
            'nightly_rate' => fake()->numberBetween(180, 680),
            'bedrooms' => $propertyType === 'commercial' || $propertyType === 'land' ? 0 : fake()->numberBetween(1, 5),
            'max_guests' => fake()->numberBetween(2, 8),
            'bathrooms' => $propertyType === 'land' ? 0 : fake()->randomElement([1, 1.5, 2, 2.5, 3, 3.5]),
            'area_sqft' => fake()->numberBetween(650, 4200),
            'rating' => fake()->randomFloat(2, 4.75, 4.99),
            'reviews_count' => fake()->numberBetween(12, 86),
            'badge_label' => 'Gold Managed',
            'address' => fake()->streetAddress(),
            'city' => fake()->randomElement(['Austin', 'Seattle', 'Denver', 'San Diego', 'Chicago', 'Boston']),
            'state' => fake()->randomElement(['TX', 'WA', 'CO', 'CA', 'IL', 'MA']),
            'zip_code' => fake()->postcode(),
            'image_path' => 'images/properties/modern-apartment.svg',
            'amenities' => fake()->randomElements(Property::AMENITY_OPTIONS, fake()->numberBetween(3, 6)),
            'is_featured' => fake()->boolean(30),
            'published_at' => now(),
        ];
    }
}
