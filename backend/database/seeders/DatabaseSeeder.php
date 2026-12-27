<?php

namespace Database\Seeders;

use App\Models\CalendarBlock;
use App\Models\ChannelConnection;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@pms.local'],
            [
                'name' => 'Alex Rivera',
                'role' => 'admin',
                'password' => Hash::make('password'),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'maryannmendoza@pms.local'],
            [
                'name' => 'MaryAnnMendoza',
                'role' => 'admin',
                'password' => Hash::make('12345'),
            ]
        );

        $properties = [
            [
                'title' => 'Amalfi Cliffside Villa',
                'description' => "Sunlit limestone residence perched above the Tyrrhenian Sea with a heated infinity pool, terraced lemon grove, and dedicated estate manager.\n\nExpansive stone terraces, an al fresco wood-fired dining pergola, private coastal steps, and panoramic golden-hour views across Ravello make this our flagship Mediterranean sanctuary.",
                'property_type' => 'house',
                'category' => 'villas',
                'listing_type' => 'rent',
                'status' => 'published',
                'price' => 14500,
                'nightly_rate' => 680,
                'bedrooms' => 4,
                'max_guests' => 8,
                'bathrooms' => 4.0,
                'area_sqft' => 3850,
                'rating' => 4.98,
                'reviews_count' => 42,
                'address' => 'Via della Costiera 18',
                'city' => 'Ravello',
                'state' => 'Italy',
                'zip_code' => '84010',
                'image_path' => 'images/properties/amalfi-villa.jpg',
                'amenities' => ['Swimming Pool', 'Garden', 'Air Conditioning', 'Balcony', '24/7 Security', 'High-Speed Internet', 'Smart Home'],
                'is_featured' => true,
                'badge_label' => 'Signature Residence',
            ],
            [
                'title' => 'Soho Skylight Loft',
                'description' => "Sun-filled cast-iron gallery loft in the heart of Soho featuring 13-foot ceilings, industrial factory windows, wide-plank white oak floors, and museum-grade lighting.\n\nSteps from flagship galleries, dining, and private concierge services with seamless multi-channel availability sync.",
                'property_type' => 'apartment',
                'category' => 'city-lofts',
                'listing_type' => 'rent',
                'status' => 'published',
                'price' => 8400,
                'nightly_rate' => 385,
                'bedrooms' => 2,
                'max_guests' => 4,
                'bathrooms' => 2.0,
                'area_sqft' => 1720,
                'rating' => 4.94,
                'reviews_count' => 38,
                'address' => '114 Mercer Street, Loft 5B',
                'city' => 'New York',
                'state' => 'NY',
                'zip_code' => '10012',
                'image_path' => 'images/properties/soho-loft.jpg',
                'amenities' => ['Elevator', 'Air Conditioning', 'High-Speed Internet', 'Washer & Dryer', 'Smart Home', '24/7 Security'],
                'is_featured' => false,
                'badge_label' => 'Gold Managed',
            ],
            [
                'title' => 'Kyoto Cedar Machiya',
                'description' => "Restored century-old wooden townhouse nestled in Higashiyama, pairing hinoki cedar joinery and hand-woven tatami rooms with a tranquil moss courtyard garden and deep soaking cypress bath.\n\nIncludes private tea room, heated floors, and curated neighborhood concierge guide.",
                'property_type' => 'townhouse',
                'category' => 'historic',
                'listing_type' => 'rent',
                'status' => 'published',
                'price' => 6900,
                'nightly_rate' => 310,
                'bedrooms' => 2,
                'max_guests' => 4,
                'bathrooms' => 2.0,
                'area_sqft' => 1480,
                'rating' => 4.96,
                'reviews_count' => 51,
                'address' => '422 Higashiyama-ku',
                'city' => 'Kyoto',
                'state' => 'Japan',
                'zip_code' => '605-0825',
                'image_path' => 'images/properties/kyoto-machiya.jpg',
                'amenities' => ['Garden', 'Air Conditioning', 'High-Speed Internet', 'Washer & Dryer', 'Smart Home'],
                'is_featured' => false,
                'badge_label' => 'Gold Managed',
            ],
            [
                'title' => 'Aspen Timber Chalet',
                'description' => "Architectural mountain chalet wrapped in Douglas fir timber and river stone with direct ski access, radiant snow-melt patios, roaring stone hearth, and panoramic alpine views.\n\nEquipped with a heated gear room, outdoor cedar hot tub, and private chauffeur coordination.",
                'property_type' => 'house',
                'category' => 'alpine',
                'listing_type' => 'rent',
                'status' => 'published',
                'price' => 11800,
                'nightly_rate' => 540,
                'bedrooms' => 3,
                'max_guests' => 6,
                'bathrooms' => 3.5,
                'area_sqft' => 3120,
                'rating' => 4.91,
                'reviews_count' => 29,
                'address' => '705 Red Mountain Road',
                'city' => 'Aspen',
                'state' => 'CO',
                'zip_code' => '81611',
                'image_path' => 'images/properties/aspen-chalet.jpg',
                'amenities' => ['Parking', 'Balcony', 'Smart Home', 'Washer & Dryer', 'High-Speed Internet', 'Pet Friendly'],
                'is_featured' => false,
                'badge_label' => 'Gold Managed',
            ],
            [
                'title' => 'Lisbon Azulejo Penthouse',
                'description' => "Sun-drenched top-floor penthouse in Chiado featuring an expansive terracotta terrace lined with olive trees, handcrafted Portuguese tiles, and sweeping views over the Tagus River.\n\nDesigned for effortless indoor-outdoor living with floor-to-ceiling French doors and bespoke linen interiors.",
                'property_type' => 'condo',
                'category' => 'coastal',
                'listing_type' => 'rent',
                'status' => 'published',
                'price' => 6400,
                'nightly_rate' => 295,
                'bedrooms' => 2,
                'max_guests' => 4,
                'bathrooms' => 2.0,
                'area_sqft' => 1540,
                'rating' => 4.89,
                'reviews_count' => 34,
                'address' => 'Rua Garrett 82, Cobertura',
                'city' => 'Lisbon',
                'state' => 'Portugal',
                'zip_code' => '1200-204',
                'image_path' => 'images/properties/lisbon-penthouse.jpg',
                'amenities' => ['Balcony', 'Elevator', 'Air Conditioning', 'High-Speed Internet', 'Washer & Dryer'],
                'is_featured' => false,
                'badge_label' => 'Coastal',
            ],
            [
                'title' => 'Joshua Tree Desert Pavilion',
                'description' => "Minimalist cedar-and-glass desert sanctuary cantilevered among ancient granite boulders with unobstructed sunset and stargazing horizons.\n\nFeatures plunge pool, architectural concrete hearth, solar microgrid, and complete desert privacy.",
                'property_type' => 'house',
                'category' => 'villas',
                'listing_type' => 'rent',
                'status' => 'published',
                'price' => 9200,
                'nightly_rate' => 420,
                'bedrooms' => 2,
                'max_guests' => 4,
                'bathrooms' => 2.0,
                'area_sqft' => 1960,
                'rating' => 4.97,
                'reviews_count' => 47,
                'address' => '6140 Boulder Crest Trail',
                'city' => 'Joshua Tree',
                'state' => 'CA',
                'zip_code' => '92252',
                'image_path' => 'images/properties/joshua-tree-pavilion.jpg',
                'amenities' => ['Swimming Pool', 'Parking', 'Air Conditioning', 'Smart Home', 'High-Speed Internet', 'Pet Friendly'],
                'is_featured' => false,
                'badge_label' => 'Gold Managed',
            ],
            [
                'title' => 'Cotswolds Stone Barn',
                'description' => "Seventeenth-century honey-colored limestone barn thoughtfully reimagined with soaring vaulted oak trusses, flagstones, bespoke country kitchen, and walled English meadow garden.\n\nIdeal for serene countryside retreats with cozy fireplace evenings and village footpaths from the gate.",
                'property_type' => 'house',
                'category' => 'historic',
                'listing_type' => 'rent',
                'status' => 'published',
                'price' => 7900,
                'nightly_rate' => 360,
                'bedrooms' => 3,
                'max_guests' => 5,
                'bathrooms' => 2.5,
                'area_sqft' => 2450,
                'rating' => 4.93,
                'reviews_count' => 31,
                'address' => 'Meadow Lane, Burford',
                'city' => 'Oxfordshire',
                'state' => 'UK',
                'zip_code' => 'OX18 4RY',
                'image_path' => 'images/properties/cotswolds-barn.jpg',
                'amenities' => ['Garden', 'Parking', 'Washer & Dryer', 'High-Speed Internet', 'Pet Friendly'],
                'is_featured' => false,
                'badge_label' => 'Historic',
            ],
            [
                'title' => 'Lake Como Boat House (Draft)',
                'description' => "Upcoming waterfront estate currently undergoing final photography and channel onboarding for summer release.",
                'property_type' => 'house',
                'category' => 'coastal',
                'listing_type' => 'rent',
                'status' => 'draft',
                'price' => 16000,
                'nightly_rate' => 750,
                'bedrooms' => 4,
                'max_guests' => 8,
                'bathrooms' => 4.0,
                'area_sqft' => 3400,
                'rating' => 4.95,
                'reviews_count' => 14,
                'address' => 'Via Regina 41',
                'city' => 'Bellagio',
                'state' => 'Italy',
                'zip_code' => '22021',
                'image_path' => 'images/properties/amalfi-villa.jpg',
                'amenities' => ['Swimming Pool', 'Garden', 'Balcony', '24/7 Security'],
                'is_featured' => false,
                'badge_label' => 'Gold Managed',
            ],
        ];

        $seededProperties = [];

        foreach ($properties as $index => $data) {
            $property = Property::query()->updateOrCreate(
                ['title' => $data['title']],
                array_merge($data, [
                    'user_id' => $admin->id,
                    'ical_token' => Str::random(32),
                    'published_at' => $data['status'] === 'published' ? now()->subDays($index + 1) : null,
                ])
            );

            $seededProperties[] = $property;
        }

        $this->seedChannelConnectionsAndCalendar($seededProperties);

        if (Inquiry::query()->count() === 0 && count($seededProperties) >= 3) {
            Inquiry::query()->create([
                'property_id' => $seededProperties[0]->id,
                'name' => 'Camille Laurent',
                'email' => 'camille.laurent@example.com',
                'phone' => '+33 6 55 48 19 20',
                'check_in' => now()->addDays(24)->toDateString(),
                'check_out' => now()->addDays(29)->toDateString(),
                'guests' => 6,
                'message' => 'We would love to reserve Amalfi Cliffside Villa for a family celebration and arrange private boat transfers from Positano.',
                'status' => 'new',
            ]);

            Inquiry::query()->create([
                'property_id' => $seededProperties[1]->id,
                'name' => 'Marcus Sterling',
                'email' => 'm.sterling@example.com',
                'phone' => '(212) 555-0194',
                'check_in' => now()->addDays(14)->toDateString(),
                'check_out' => now()->addDays(18)->toDateString(),
                'guests' => 2,
                'message' => 'Inquiring about Soho Skylight Loft for Fashion Week — can we confirm early check-in availability?',
                'status' => 'scheduled',
                'admin_notes' => 'Early check-in approved at 12:30 PM.',
            ]);

            Inquiry::query()->create([
                'property_id' => $seededProperties[2]->id,
                'name' => 'Kenji Watanabe',
                'email' => 'kenji.w@example.com',
                'phone' => '+81 90-5555-0182',
                'message' => 'Could you share private kaiseki chef options during a 5-night stay at Kyoto Cedar Machiya?',
                'status' => 'contacted',
                'admin_notes' => 'Sent Kyoto private dining concierge brochure.',
            ]);
        }
    }

    /**
     * @param  list<Property>  $seededProperties
     */
    private function seedChannelConnectionsAndCalendar(array $seededProperties): void
    {
        if (ChannelConnection::query()->count() > 0 || count($seededProperties) < 6) {
            return;
        }

        $today = now()->startOfDay();

        // Amalfi Cliffside Villa — Airbnb + Booking.com
        $amalfiAirbnb = ChannelConnection::query()->create([
            'property_id' => $seededProperties[0]->id,
            'channel' => 'airbnb',
            'name' => 'Airbnb Luxe — Amalfi Cliffside Villa',
            'ical_import_url' => 'https://www.airbnb.com/calendar/ical/example-amalfi-1001.ics?s=demo',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(6),
            'last_synced_events' => 2,
        ]);

        $amalfiBooking = ChannelConnection::query()->create([
            'property_id' => $seededProperties[0]->id,
            'channel' => 'booking_com',
            'name' => 'Booking.com — Amalfi Cliffside Villa',
            'ical_import_url' => 'https://admin.booking.com/hotel/hoteladmin/ical.html?t=example-amalfi-2001',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(6),
            'last_synced_events' => 1,
        ]);

        CalendarBlock::query()->create([
            'property_id' => $seededProperties[0]->id,
            'channel_connection_id' => $amalfiAirbnb->id,
            'source' => 'airbnb',
            'external_uid' => 'airbnb-amalfi-101',
            'guest_name' => 'Hannah Brooks',
            'summary' => 'Airbnb Reservation — Hannah Brooks',
            'start_date' => $today->copy()->addDays(2),
            'end_date' => $today->copy()->addDays(6),
            'status' => 'confirmed',
            'notes' => 'Auto-imported from Airbnb iCal feed.',
        ]);

        CalendarBlock::query()->create([
            'property_id' => $seededProperties[0]->id,
            'channel_connection_id' => $amalfiBooking->id,
            'source' => 'booking_com',
            'external_uid' => 'bcom-amalfi-202',
            'guest_name' => 'Lukas Weber',
            'summary' => 'Booking.com Reservation — Lukas Weber',
            'start_date' => $today->copy()->addDays(9),
            'end_date' => $today->copy()->addDays(13),
            'status' => 'confirmed',
            'notes' => 'Auto-imported from Booking.com iCal feed.',
        ]);

        CalendarBlock::query()->create([
            'property_id' => $seededProperties[0]->id,
            'channel_connection_id' => $amalfiAirbnb->id,
            'source' => 'airbnb',
            'external_uid' => 'airbnb-amalfi-109',
            'guest_name' => 'Chloe Tanaka',
            'summary' => 'Airbnb Reservation — Chloe Tanaka',
            'start_date' => $today->copy()->addDays(17),
            'end_date' => $today->copy()->addDays(21),
            'status' => 'confirmed',
        ]);

        // Soho Skylight Loft — Airbnb + Booking.com
        $sohoAirbnb = ChannelConnection::query()->create([
            'property_id' => $seededProperties[1]->id,
            'channel' => 'airbnb',
            'name' => 'Airbnb — Soho Skylight Loft',
            'ical_import_url' => 'https://www.airbnb.com/calendar/ical/example-soho-1002.ics?s=demo',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(9),
            'last_synced_events' => 1,
        ]);

        $sohoBooking = ChannelConnection::query()->create([
            'property_id' => $seededProperties[1]->id,
            'channel' => 'booking_com',
            'name' => 'Booking.com — Soho Skylight Loft',
            'ical_import_url' => 'https://admin.booking.com/hotel/hoteladmin/ical.html?t=example-soho-2002',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(9),
            'last_synced_events' => 1,
        ]);

        CalendarBlock::query()->create([
            'property_id' => $seededProperties[1]->id,
            'channel_connection_id' => $sohoBooking->id,
            'source' => 'booking_com',
            'external_uid' => 'bcom-soho-301',
            'guest_name' => 'Mateo Silva',
            'summary' => 'Booking.com Reservation — Mateo Silva',
            'start_date' => $today->copy()->addDays(4),
            'end_date' => $today->copy()->addDays(8),
            'status' => 'confirmed',
        ]);

        CalendarBlock::query()->create([
            'property_id' => $seededProperties[1]->id,
            'channel_connection_id' => $sohoAirbnb->id,
            'source' => 'airbnb',
            'external_uid' => 'airbnb-soho-302',
            'guest_name' => 'Nadia Benali',
            'summary' => 'Airbnb Reservation — Nadia Benali',
            'start_date' => $today->copy()->addDays(13),
            'end_date' => $today->copy()->addDays(17),
            'status' => 'confirmed',
        ]);

        // Kyoto Cedar Machiya — Airbnb + Owner Block
        $kyotoAirbnb = ChannelConnection::query()->create([
            'property_id' => $seededProperties[2]->id,
            'channel' => 'airbnb',
            'name' => 'Airbnb — Kyoto Cedar Machiya',
            'ical_import_url' => 'https://www.airbnb.com/calendar/ical/example-kyoto-1003.ics?s=demo',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(4),
            'last_synced_events' => 1,
        ]);

        ChannelConnection::query()->create([
            'property_id' => $seededProperties[2]->id,
            'channel' => 'booking_com',
            'name' => 'Booking.com — Kyoto Machiya',
            'ical_import_url' => 'https://admin.booking.com/hotel/hoteladmin/ical.html?t=example-kyoto-2003',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(4),
            'last_synced_events' => 0,
        ]);

        CalendarBlock::query()->create([
            'property_id' => $seededProperties[2]->id,
            'channel_connection_id' => $kyotoAirbnb->id,
            'source' => 'airbnb',
            'external_uid' => 'airbnb-kyoto-401',
            'guest_name' => 'Sofia Lindqvist',
            'summary' => 'Airbnb Reservation — Sofia Lindqvist',
            'start_date' => $today->copy()->addDays(5),
            'end_date' => $today->copy()->addDays(10),
            'status' => 'confirmed',
        ]);

        CalendarBlock::query()->create([
            'property_id' => $seededProperties[2]->id,
            'source' => 'manual',
            'summary' => 'Garden & Tatami Maintenance',
            'start_date' => $today->copy()->addDays(11),
            'end_date' => $today->copy()->addDays(12),
            'status' => 'blocked',
        ]);

        // Aspen Timber Chalet — Booking.com + Direct
        $aspenBooking = ChannelConnection::query()->create([
            'property_id' => $seededProperties[3]->id,
            'channel' => 'booking_com',
            'name' => 'Booking.com — Aspen Timber Chalet',
            'ical_import_url' => 'https://admin.booking.com/hotel/hoteladmin/ical.html?t=example-aspen-2004',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(12),
            'last_synced_events' => 1,
        ]);

        CalendarBlock::query()->create([
            'property_id' => $seededProperties[3]->id,
            'channel_connection_id' => $aspenBooking->id,
            'source' => 'booking_com',
            'external_uid' => 'bcom-aspen-501',
            'guest_name' => 'Owen Gallagher',
            'summary' => 'Booking.com Reservation — Owen Gallagher',
            'start_date' => $today->copy()->addDays(3),
            'end_date' => $today->copy()->addDays(7),
            'status' => 'confirmed',
        ]);

        CalendarBlock::query()->create([
            'property_id' => $seededProperties[3]->id,
            'source' => 'direct',
            'guest_name' => 'Priya Nair',
            'summary' => 'Direct Booking — Priya Nair',
            'start_date' => $today->copy()->addDays(15),
            'end_date' => $today->copy()->addDays(19),
            'status' => 'confirmed',
        ]);

        // Lisbon & Joshua Tree — Connected to Airbnb & Booking.com
        ChannelConnection::query()->create([
            'property_id' => $seededProperties[4]->id,
            'channel' => 'airbnb',
            'name' => 'Airbnb — Lisbon Penthouse',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(7),
        ]);

        ChannelConnection::query()->create([
            'property_id' => $seededProperties[5]->id,
            'channel' => 'airbnb',
            'name' => 'Airbnb — Joshua Tree Pavilion',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(7),
        ]);

        ChannelConnection::query()->create([
            'property_id' => $seededProperties[5]->id,
            'channel' => 'booking_com',
            'name' => 'Booking.com — Joshua Tree Pavilion',
            'is_active' => true,
            'last_sync_status' => 'success',
            'last_synced_at' => now()->subMinutes(7),
        ]);
    }
}
