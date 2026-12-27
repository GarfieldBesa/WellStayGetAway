<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/properties')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_sign_in_and_view_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@pms.local',
            'role' => 'admin',
        ]);

        $this->post('/admin/login', [
            'email' => 'admin@pms.local',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Portfolio Overview')
            ->assertDontSee('Latest Inquiries');

        $this->get('/admin/inquiries')
            ->assertOk()
            ->assertSee('Under Construction');
    }

    public function test_admin_can_sign_in_with_username(): void
    {
        $admin = User::factory()->create([
            'name' => 'MaryAnnMendoza',
            'email' => 'maryannmendoza@pms.local',
            'role' => 'admin',
            'password' => '12345',
        ]);

        $this->post('/admin/login', [
            'email' => 'MaryAnnMendoza',
            'password' => '12345',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_create_update_and_delete_property(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/admin/properties', [
            'title' => 'Riverfront Glass Duplex',
            'description' => 'Spacious modern duplex with floor-to-ceiling windows and private terrace.',
            'property_type' => 'apartment',
            'listing_type' => 'rent',
            'status' => 'published',
            'price' => 4100,
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'area_sqft' => 1750,
            'address' => '550 Riverfront Way',
            'city' => 'Portland',
            'state' => 'OR',
            'zip_code' => '97209',
            'amenities' => ['Parking', 'Balcony'],
            'is_featured' => true,
        ])->assertRedirect(route('admin.properties.index'));

        $property = Property::query()->where('title', 'Riverfront Glass Duplex')->firstOrFail();
        $this->assertTrue($property->is_featured);
        $this->assertSame(['Parking', 'Balcony'], $property->amenities);

        $this->actingAs($admin)->put("/admin/properties/{$property->id}", [
            'title' => 'Riverfront Glass Duplex Updated',
            'description' => 'Updated spacious modern duplex with floor-to-ceiling windows and private terrace.',
            'property_type' => 'condo',
            'listing_type' => 'sale',
            'status' => 'published',
            'price' => 890000,
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'area_sqft' => 1750,
            'address' => '550 Riverfront Way',
            'city' => 'Portland',
            'state' => 'OR',
            'zip_code' => '97209',
            'amenities' => ['Parking'],
            'is_featured' => false,
        ])->assertRedirect(route('admin.properties.index'));

        $property->refresh();
        $this->assertSame('Riverfront Glass Duplex Updated', $property->title);
        $this->assertFalse($property->is_featured);

        $this->actingAs($admin)
            ->delete("/admin/properties/{$property->id}")
            ->assertRedirect(route('admin.properties.index'));

        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
    }

    public function test_admin_can_update_inquiry_status_and_notes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $property = Property::factory()->create();
        $inquiry = Inquiry::query()->create([
            'property_id' => $property->id,
            'name' => 'Alex Morgan',
            'email' => 'alex@example.com',
            'message' => 'Interested in a viewing this Thursday afternoon.',
            'status' => 'new',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/inquiries/{$inquiry->id}", [
                'status' => 'scheduled',
                'admin_notes' => 'Confirmed tour at 3 PM.',
            ])
            ->assertRedirect();

        $inquiry->refresh();
        $this->assertSame('scheduled', $inquiry->status);
        $this->assertSame('Confirmed tour at 3 PM.', $inquiry->admin_notes);
    }

    public function test_admin_can_submit_philippines_listing_with_full_details_and_channels(): void
    {
        Http::fake([
            '*' => Http::response("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nEND:VCALENDAR\r\n", 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/properties/create')
            ->assertRedirect(route('admin.ota.create'));

        $this->actingAs($admin)->get('/admin/ota/create')
            ->assertOk()
            ->assertSee('Add Listing')
            ->assertSee('Barangay')
            ->assertSee('Metro Manila (NCR)');

        $this->actingAs($admin)->post('/admin/properties', [
            'title' => 'BGC High Street Skyview Loft',
            'description' => 'Corner luxury condo loft overlooking Bonifacio High Street with floor-to-ceiling glass, fiber Wi-Fi, and private balcony.',
            'house_rules' => 'Valid government ID required at lobby. Quiet hours start at 10 PM.',
            'landmarks' => '3 mins walk to Bonifacio High Street, 20 mins to NAIA Terminal 3.',
            'host_contact_phone' => '+63 917 555 0198',
            'property_type' => 'condo',
            'category' => 'city-lofts',
            'listing_type' => 'rent',
            'status' => 'published',
            'currency' => 'PHP',
            'nightly_rate' => 6500,
            'cleaning_fee' => 1500,
            'security_deposit' => 10000,
            'min_nights' => 2,
            'check_in_time' => '14:00',
            'check_out_time' => '12:00',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'max_guests' => 4,
            'area_sqm' => 92,
            'address' => 'Unit 24A, One Serendra, 11th Ave',
            'barangay' => 'Fort Bonifacio',
            'city' => 'Taguig City',
            'state' => 'Metro Manila (NCR)',
            'zip_code' => '1634',
            'country' => 'Philippines',
            'amenities' => ['Fiber Wi-Fi / Starlink', 'Air Conditioning', 'Swimming Pool'],
            'airbnb_ical_url' => 'https://www.airbnb.com/calendar/ical/bgc-24a.ics?s=demo',
            'booking_ical_url' => 'https://admin.booking.com/hotel/hoteladmin/ical.html?t=bgc-24a',
        ])->assertRedirect(route('admin.properties.index'));

        $property = Property::query()->where('title', 'BGC High Street Skyview Loft')->firstOrFail();

        $this->assertSame('PHP', $property->currency);
        $this->assertSame('₱', $property->currency_symbol);
        $this->assertSame('Fort Bonifacio', $property->barangay);
        $this->assertSame('Philippines', $property->country);
        $this->assertSame(92, $property->area_sqm);
        $this->assertSame(2, $property->channelConnections()->count());

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.currency', 'PHP')
            ->assertJsonPath('data.currency_symbol', '₱')
            ->assertJsonPath('data.barangay', 'Fort Bonifacio')
            ->assertJsonPath('data.country', 'Philippines')
            ->assertJsonPath('data.area_sqm', 92)
            ->assertJsonPath('data.cleaning_fee', 1500)
            ->assertJsonPath('data.check_in_time', '14:00')
            ->assertJsonPath('data.host_contact_phone', '+63 917 555 0198');
    }

    public function test_admin_can_upload_multiple_listing_photos_and_expose_them_on_api(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $photo1 = UploadedFile::fake()->image('living-room.jpg', 800, 600);
        $photo2 = UploadedFile::fake()->image('bedroom.jpg', 800, 600);
        $photo3 = UploadedFile::fake()->image('balcony.png', 800, 600);

        $this->actingAs($admin)->post('/admin/ota', [
            'title' => 'Boracay Station 1 Beach Suite',
            'description' => 'Multi-photo beachfront residence with direct white sand access and oceanfront terrace.',
            'property_type' => 'resort',
            'category' => 'coastal',
            'status' => 'published',
            'currency' => 'PHP',
            'nightly_rate' => 9800,
            'bedrooms' => 2,
            'bathrooms' => 2,
            'max_guests' => 4,
            'address' => 'Station 1 Beachfront',
            'barangay' => 'Balabag',
            'city' => 'Malay',
            'state' => 'Aklan (Boracay)',
            'country' => 'Philippines',
            'gallery_images' => [$photo1, $photo2, $photo3],
        ])->assertRedirect();

        $property = Property::query()->where('title', 'Boracay Station 1 Beach Suite')->firstOrFail();

        $this->assertNotNull($property->image_path);
        $this->assertSame(3, $property->images()->count());

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.images_count', 3)
            ->assertJsonCount(3, 'data.images');
    }
}
