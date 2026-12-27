<?php

namespace Tests\Feature;

use App\Models\CalendarBlock;
use App\Models\ChannelConnection;
use App\Models\Property;
use App\Models\User;
use App\Services\ChannelSync\ChannelSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ChannelSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_airbnb_ical_import_automatically_blocks_dates_and_reconciles_cancellations(): void
    {
        $property = Property::factory()->create(['status' => 'published']);
        $connection = ChannelConnection::query()->create([
            'property_id' => $property->id,
            'channel' => 'airbnb',
            'name' => 'Airbnb Main Feed',
            'is_active' => true,
        ]);

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'BEGIN:VEVENT',
            'UID:airbnb-uid-100',
            'DTSTART;VALUE=DATE:20261224',
            'DTEND;VALUE=DATE:20261228',
            'SUMMARY:Reserved - Jordan Ellis',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'UID:airbnb-uid-101',
            'DTSTART;VALUE=DATE:20270102',
            'DTEND;VALUE=DATE:20270105',
            'SUMMARY:Airbnb (Not available)',
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        $service = app(ChannelSyncService::class);
        $firstSync = $service->syncFromIcalContent($connection, $ics);

        $this->assertSame('success', $firstSync['status']);
        $this->assertSame(2, $firstSync['imported']);
        $this->assertSame(2, CalendarBlock::query()->where('property_id', $property->id)->count());

        // Second sync removes airbnb-uid-101 (simulating guest cancellation on Airbnb)
        $updatedIcs = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'BEGIN:VEVENT',
            'UID:airbnb-uid-100',
            'DTSTART;VALUE=DATE:20261224',
            'DTEND;VALUE=DATE:20261228',
            'SUMMARY:Reserved - Jordan Ellis',
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        $secondSync = $service->syncFromIcalContent($connection, $updatedIcs);
        $this->assertSame(1, $secondSync['imported']);
        $this->assertSame(1, $secondSync['removed']);
        $this->assertSame(1, CalendarBlock::query()->where('property_id', $property->id)->count());
    }

    public function test_booking_com_webhook_blocks_calendar_filters_search_and_prevents_double_booking(): void
    {
        $property = Property::factory()->create([
            'title' => 'Harbor Suite',
            'status' => 'published',
        ]);
        $otherOpenProperty = Property::factory()->create([
            'title' => 'Open Garden Loft',
            'status' => 'published',
        ]);

        $bookingConn = ChannelConnection::query()->create([
            'property_id' => $property->id,
            'channel' => 'booking_com',
            'name' => 'Booking.com Harbor Suite',
            'is_active' => true,
        ]);

        $checkIn = now()->addDays(10)->toDateString();
        $checkOut = now()->addDays(14)->toDateString();

        // 1. Booking.com webhook triggers automatic calendar block
        $this->postJson("/api/webhooks/channels/{$bookingConn->webhook_token}", [
            'event' => 'booking.created',
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'external_uid' => 'bcom-9991',
            'guest_name' => 'Klara Novak',
        ])->assertCreated()
            ->assertJsonPath('data.source', 'booking_com')
            ->assertJsonPath('data.nights', 4);

        // 2. Public Vue availability endpoint immediately reflects all 4 blocked nights
        $this->getJson("/api/properties/{$property->slug}/availability")
            ->assertOk()
            ->assertJsonCount(4, 'blocked_dates')
            ->assertJsonPath('blocked_ranges.0.source', 'booking_com');

        // 3. Home search with overlapping dates excludes the booked property
        $this->getJson("/api/properties?check_in={$checkIn}&check_out={$checkOut}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $otherOpenProperty->id);

        // 4. Attempting a direct booking on overlapping dates is blocked (422)
        $overlapStart = now()->addDays(12)->toDateString();
        $overlapEnd = now()->addDays(16)->toDateString();

        $this->postJson('/api/inquiries', [
            'property_id' => $property->id,
            'name' => 'Direct Guest',
            'email' => 'guest@example.com',
            'check_in' => $overlapStart,
            'check_out' => $overlapEnd,
            'reserve_dates' => true,
            'message' => 'Trying to book dates already reserved on Booking.com.',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['check_in']);

        // 5. Same-day turnover (checking in on exact check-out day) succeeds and blocks new dates
        $turnoverEnd = now()->addDays(17)->toDateString();

        $this->postJson('/api/inquiries', [
            'property_id' => $property->id,
            'name' => 'Same Day Guest',
            'email' => 'turnover@example.com',
            'check_in' => $checkOut,
            'check_out' => $turnoverEnd,
            'reserve_dates' => true,
            'message' => 'Checking in on the same day the previous guest checks out.',
        ])->assertCreated()
            ->assertJsonPath('data.check_in', $checkOut);

        $this->assertSame(2, CalendarBlock::query()->where('property_id', $property->id)->count());
    }

    public function test_outbound_ical_feed_exports_all_active_channel_blocks(): void
    {
        $property = Property::factory()->create(['status' => 'published']);
        CalendarBlock::query()->create([
            'property_id' => $property->id,
            'source' => 'airbnb',
            'summary' => 'Airbnb Reservation — Maya',
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'status' => 'confirmed',
        ]);

        $response = $this->get("/ical/properties/{$property->slug}/{$property->ical_token}.ics");

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertSee('BEGIN:VCALENDAR', false)
            ->assertSee('BEGIN:VEVENT', false)
            ->assertSee('Reserved (Airbnb)', false);
    }

    public function test_admin_can_view_master_calendar_and_simulate_airbnb_booking(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $property = Property::factory()->create(['status' => 'published']);

        $this->actingAs($admin)
            ->get('/admin/calendar')
            ->assertOk()
            ->assertSee('Multi-Property Availability Tape Chart');

        $this->actingAs($admin)
            ->get("/admin/properties/{$property->id}/calendar")
            ->assertOk()
            ->assertSee('Outbound iCal Export Feed');

        $this->actingAs($admin)
            ->post("/admin/properties/{$property->id}/blocks", [
                'source' => 'airbnb',
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(8)->toDateString(),
                'guest_name' => 'Elena Vance',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('calendar_blocks', [
            'property_id' => $property->id,
            'source' => 'airbnb',
            'guest_name' => 'Elena Vance',
        ]);
    }

    public function test_admin_can_manually_add_airbnb_listing_and_auto_block_calendar(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/airbnb/create')
            ->assertOk()
            ->assertSee('Hub-and-Spoke Multi-Channel Onboarding');

        $icsStart = now()->addDays(4)->format('Ymd');
        $icsEnd = now()->addDays(7)->format('Ymd');
        $icsContent = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'BEGIN:VEVENT',
            'UID:airbnb-onboard-777',
            "DTSTART;VALUE=DATE:{$icsStart}",
            "DTEND;VALUE=DATE:{$icsEnd}",
            'SUMMARY:Reserved - Sofia Cruz',
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        $icsFile = UploadedFile::fake()->createWithContent('airbnb-export.ics', $icsContent);

        $manualStart = now()->addDays(12)->toDateString();
        $manualEnd = now()->addDays(15)->toDateString();

        $response = $this->actingAs($admin)->post('/admin/airbnb', [
            'title' => 'Siargao Cloud 9 Palm Villa',
            'description' => 'Tropical beachfront villa steps from Cloud 9 surf break with private plunge pool and Starlink internet.',
            'property_type' => 'resort',
            'category' => 'coastal',
            'status' => 'published',
            'currency' => 'PHP',
            'nightly_rate' => 8500,
            'cleaning_fee' => 1500,
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'max_guests' => 6,
            'area_sqm' => 140,
            'address' => 'Tourism Road, Cloud 9',
            'barangay' => 'Catangnan',
            'city' => 'General Luna',
            'state' => 'Surigao del Norte (Siargao)',
            'country' => 'Philippines',
            'airbnb_listing_url' => 'https://www.airbnb.com/rooms/98765432',
            'airbnb_ics_file' => $icsFile,
            'initial_blocks' => [
                [
                    'start_date' => $manualStart,
                    'end_date' => $manualEnd,
                    'guest_name' => 'Miguel Reyes',
                ],
            ],
        ]);

        $property = Property::query()->where('title', 'Siargao Cloud 9 Palm Villa')->firstOrFail();

        $response->assertRedirect(route('admin.properties.calendar', $property));

        $this->assertDatabaseHas('channel_connections', [
            'property_id' => $property->id,
            'channel' => 'airbnb',
            'external_listing_url' => 'https://www.airbnb.com/rooms/98765432',
        ]);

        // Both the .ics event (3 nights) and the manually entered stay (3 nights) are auto-blocked
        $this->assertSame(2, $property->calendarBlocks()->count());

        // Automatically appears on Admin Master Calendar
        $this->actingAs($admin)
            ->get('/admin/calendar')
            ->assertOk()
            ->assertSee('Siargao Cloud 9 Palm Villa');

        // Automatically blocks all 6 nights on the Vue.js public availability API
        $this->getJson("/api/properties/{$property->slug}/availability")
            ->assertOk()
            ->assertJsonCount(6, 'blocked_dates')
            ->assertJsonPath('currency_symbol', '₱');
    }

    public function test_admin_can_connect_agoda_airbnb_and_booking_com_to_single_listing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $agodaIcsStart = now()->addDays(2)->format('Ymd');
        $agodaIcsEnd = now()->addDays(5)->format('Ymd');
        $agodaIcs = UploadedFile::fake()->createWithContent('agoda.ics', implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'BEGIN:VEVENT',
            'UID:agoda-res-555',
            "DTSTART;VALUE=DATE:{$agodaIcsStart}",
            "DTEND;VALUE=DATE:{$agodaIcsEnd}",
            'SUMMARY:Reserved - Agoda Guest',
            'END:VEVENT',
            'END:VCALENDAR',
        ]));

        $bookingStart = now()->addDays(9)->toDateString();
        $bookingEnd = now()->addDays(11)->toDateString();

        $this->actingAs($admin)->post('/admin/ota', [
            'title' => 'El Nido Coral Cliff Villa',
            'description' => 'Private cliffside retreat in El Nido cross-listed across Airbnb, Agoda, and Booking.com.',
            'property_type' => 'resort',
            'category' => 'coastal',
            'status' => 'published',
            'currency' => 'PHP',
            'nightly_rate' => 11500,
            'bedrooms' => 3,
            'bathrooms' => 3,
            'max_guests' => 6,
            'address' => 'Corong-Corong Beach Road',
            'barangay' => 'Corong-Corong',
            'city' => 'El Nido',
            'state' => 'Palawan (El Nido / Coron)',
            'country' => 'Philippines',
            'channels' => [
                [
                    'channel' => 'airbnb',
                    'external_listing_url' => 'https://www.airbnb.com/rooms/11223344',
                ],
                [
                    'channel' => 'agoda',
                    'external_listing_url' => 'https://www.agoda.com/el-nido-coral-cliff-villa',
                    'ics_file' => $agodaIcs,
                ],
                [
                    'channel' => 'booking_com',
                    'external_listing_url' => 'https://www.booking.com/hotel/ph/el-nido-coral-cliff.html',
                ],
            ],
            'initial_blocks' => [
                [
                    'source' => 'booking_com',
                    'start_date' => $bookingStart,
                    'end_date' => $bookingEnd,
                    'guest_name' => 'Carlo Mendoza',
                ],
            ],
        ])->assertRedirect();

        $property = Property::query()->where('title', 'El Nido Coral Cliff Villa')->firstOrFail();

        $this->assertSame(3, $property->channelConnections()->count());
        $this->assertDatabaseHas('calendar_blocks', ['property_id' => $property->id, 'source' => 'agoda']);
        $this->assertDatabaseHas('calendar_blocks', ['property_id' => $property->id, 'source' => 'booking_com']);

        // Unified Outbound iCal feed includes BOTH Agoda and Booking.com blocks
        $this->get("/ical/properties/{$property->slug}/{$property->ical_token}.ics")
            ->assertOk()
            ->assertSee('Reserved (Agoda)', false)
            ->assertSee('Reserved (Booking.com)', false);

        // Vue.js availability API blocks all 5 nights (3 Agoda + 2 Booking.com)
        $this->getJson("/api/properties/{$property->slug}/availability")
            ->assertOk()
            ->assertJsonCount(5, 'blocked_dates')
            ->assertJsonCount(3, 'connected_channels');
    }

    public function test_ota_only_listing_requires_property_name_syncs_calendars_and_stays_hidden_from_frontend(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // 1. Property Name is strictly required
        $this->actingAs($admin)
            ->post('/admin/ota-sync', [
                'title' => '',
            ])
            ->assertSessionHasErrors(['title' => 'Property Name is required.']);

        // 2. Create OTA-only listing with Property Name + Agoda .ics + Airbnb manual stay (no storefront fields!)
        $agodaStart = now()->addDays(3)->format('Ymd');
        $agodaEnd = now()->addDays(6)->format('Ymd');
        $agodaFile = UploadedFile::fake()->createWithContent('agoda-only.ics', implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'BEGIN:VEVENT',
            'UID:ota-only-agoda-1',
            "DTSTART;VALUE=DATE:{$agodaStart}",
            "DTEND;VALUE=DATE:{$agodaEnd}",
            'SUMMARY:Reserved - Agoda Guest',
            'END:VEVENT',
            'END:VCALENDAR',
        ]));

        $airbnbStart = now()->addDays(10)->toDateString();
        $airbnbEnd = now()->addDays(12)->toDateString();

        $this->actingAs($admin)
            ->post('/admin/ota-sync', [
                'title' => 'One Serendra Unit 12C (OTA Only)',
                'city' => 'Taguig City',
                'channels' => [
                    [
                        'channel' => 'agoda',
                        'external_listing_url' => 'https://www.agoda.com/one-serendra-12c',
                        'ics_file' => $agodaFile,
                    ],
                ],
                'initial_blocks' => [
                    [
                        'source' => 'airbnb',
                        'start_date' => $airbnbStart,
                        'end_date' => $airbnbEnd,
                        'guest_name' => 'Ana Lim',
                    ],
                ],
            ])
            ->assertRedirect();

        $property = Property::query()->where('title', 'One Serendra Unit 12C (OTA Only)')->firstOrFail();
        $this->assertTrue($property->is_ota_only);
        $this->assertSame('ota_only', $property->status);
        $this->assertSame(2, $property->calendarBlocks()->count());

        // 3. Strictly hidden from ALL public Vue.js frontend APIs
        $this->getJson('/api/properties')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('total_listings', 0);

        $this->getJson("/api/properties/{$property->slug}")->assertNotFound();
        $this->getJson("/api/properties/{$property->slug}/availability")->assertNotFound();

        // 4. Visible on Admin OTA-Only page, Master Calendar, and Outbound .ics feed for OTAs
        $this->actingAs($admin)
            ->get('/admin/ota-sync')
            ->assertOk()
            ->assertSee('One Serendra Unit 12C (OTA Only)');

        $this->actingAs($admin)
            ->get('/admin/calendar?scope=ota_only')
            ->assertOk()
            ->assertSee('One Serendra Unit 12C (OTA Only)');

        $this->get("/ical/properties/{$property->slug}/{$property->ical_token}.ics")
            ->assertOk()
            ->assertSee('Reserved (Agoda)', false)
            ->assertSee('Reserved (Airbnb)', false);

        // 5. Promote to Website converts cleanly to Draft storefront listing
        $this->actingAs($admin)
            ->patch("/admin/ota-sync/{$property->id}/promote")
            ->assertRedirect(route('admin.properties.edit', $property));

        $property->refresh();
        $this->assertFalse($property->is_ota_only);
        $this->assertSame('draft', $property->status);
    }

    public function test_admin_can_connect_multiple_platforms_edit_and_delete_channel_connection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $property = Property::factory()->create([
            'title' => 'Boracay Station 1 Suite',
            'status' => 'published',
        ]);

        // 1. Batch-connect multiple platforms at once
        $this->actingAs($admin)
            ->post("/admin/properties/{$property->id}/channels", [
                'channels' => [
                    [
                        'channel' => 'airbnb',
                        'name' => 'Airbnb Primary',
                        'external_listing_url' => 'https://www.airbnb.com/rooms/555111',
                    ],
                    [
                        'channel' => 'agoda',
                        'name' => '',
                        'external_listing_url' => 'https://www.agoda.com/boracay-station-1',
                    ],
                    [
                        'channel' => 'booking_com',
                        'name' => 'Booking.com Suite',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(3, $property->channelConnections()->count());
        $this->assertDatabaseHas('channel_connections', [
            'property_id' => $property->id,
            'channel' => 'airbnb',
            'name' => 'Airbnb Primary',
        ]);
        $this->assertDatabaseHas('channel_connections', [
            'property_id' => $property->id,
            'channel' => 'agoda',
            'name' => 'Agoda — Boracay Station 1 Suite',
        ]);

        // Master Calendar & Property Calendar show Connected Platforms + Edit/Delete + Multi-Platform Form
        $this->actingAs($admin)
            ->get('/admin/calendar')
            ->assertOk()
            ->assertSee('Connected Platforms (3)')
            ->assertSee('Airbnb Primary')
            ->assertSee('Connect Multiple Platforms to Listing');

        $this->actingAs($admin)
            ->get("/admin/properties/{$property->id}/calendar")
            ->assertOk()
            ->assertSee('Airbnb Primary')
            ->assertSee('Add Another Platform');

        // 2. Edit a connection: switch platform, rename, and pause auto-sync
        $connection = $property->channelConnections()->where('channel', 'booking_com')->firstOrFail();

        CalendarBlock::query()->create([
            'property_id' => $property->id,
            'channel_connection_id' => $connection->id,
            'source' => 'booking_com',
            'summary' => 'Reserved - Booking.com',
            'start_date' => now()->addDays(15)->toDateString(),
            'end_date' => now()->addDays(18)->toDateString(),
            'status' => 'confirmed',
        ]);

        $this->actingAs($admin)
            ->put("/admin/channels/{$connection->id}", [
                'channel' => 'expedia',
                'name' => 'Expedia Main Feed',
                'external_listing_url' => 'https://www.expedia.com/boracay-suite',
                'ical_import_url' => '',
                'is_active' => '0',
            ])
            ->assertRedirect();

        $connection->refresh();
        $this->assertSame('expedia', $connection->channel);
        $this->assertSame('Expedia Main Feed', $connection->name);
        $this->assertFalse($connection->is_active);
        $this->assertDatabaseHas('calendar_blocks', [
            'channel_connection_id' => $connection->id,
            'source' => 'expedia',
        ]);

        // 3. Delete the connection and verify its synced blocks are also removed
        $this->actingAs($admin)
            ->delete("/admin/channels/{$connection->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('channel_connections', ['id' => $connection->id]);
        $this->assertDatabaseMissing('calendar_blocks', ['channel_connection_id' => $connection->id]);
        $this->assertSame(2, $property->channelConnections()->count());
    }

    public function test_duplicate_platform_connections_are_rejected_on_add_and_edit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $property = Property::factory()->create([
            'title' => 'Makati Sky Loft',
            'status' => 'published',
        ]);

        // 1. Duplicate platform within the same batch submission is rejected (nothing created)
        $this->actingAs($admin)
            ->post("/admin/properties/{$property->id}/channels", [
                'channels' => [
                    ['channel' => 'airbnb', 'name' => 'Airbnb 1'],
                    ['channel' => 'airbnb', 'name' => 'Airbnb 2'],
                ],
            ])
            ->assertSessionHasErrors(['channels.1.channel']);

        $this->assertSame(0, $property->channelConnections()->count());

        // 2. Connect Airbnb + Agoda legitimately
        $this->actingAs($admin)
            ->post("/admin/properties/{$property->id}/channels", [
                'channels' => [
                    ['channel' => 'airbnb', 'name' => 'Airbnb Main'],
                    ['channel' => 'agoda', 'name' => 'Agoda Main'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $property->channelConnections()->count());

        // 3. Adding an already-connected platform (batch or single) is rejected
        $this->actingAs($admin)
            ->post("/admin/properties/{$property->id}/channels", [
                'channels' => [
                    ['channel' => 'airbnb', 'name' => 'Another Airbnb'],
                    ['channel' => 'booking_com', 'name' => 'Booking.com'],
                ],
            ])
            ->assertSessionHasErrors(['channels.0.channel']);

        $this->actingAs($admin)
            ->post("/admin/properties/{$property->id}/channels", [
                'channel' => 'agoda',
                'name' => 'Duplicate Agoda',
            ])
            ->assertSessionHasErrors(['channel']);

        $this->assertSame(2, $property->channelConnections()->count());

        // 4. Editing Agoda to Airbnb (already connected) is rejected
        $agoda = $property->channelConnections()->where('channel', 'agoda')->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/channels/{$agoda->id}", [
                'channel' => 'airbnb',
                'name' => 'Tried Switching to Airbnb',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors(['channel']);

        $this->assertSame('agoda', $agoda->fresh()->channel);
    }

    public function test_frontend_inquiry_sends_email_to_mary_ann_mendoza_and_returns_confirmation(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $property = Property::factory()->create([
            'title' => 'Tagaytay Ridge Glass Villa',
            'status' => 'published',
        ]);

        $response = $this->postJson('/api/inquiries', [
            'property_id' => $property->id,
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'phone' => '+63 917 123 4567',
            'guests' => 4,
            'message' => 'Hello, is this available for next weekend?',
        ]);

        $response->assertCreated()
            ->assertJsonPath('recipient.email', 'maryann.mendoza@wellstaygetaway.com')
            ->assertJsonPath('email_sent', true)
            ->assertJsonFragment([
                'message' => 'Your inquiry has already been sent to Mary Ann Mendoza and she will get in touch shortly. Thank you.',
            ]);

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\PropertyInquiryMail::class, function ($mail) use ($property) {
            return $mail->hasTo('maryann.mendoza@wellstaygetaway.com')
                && $mail->property->is($property)
                && $mail->inquiry->email === 'juan@example.com';
        });
    }
}
