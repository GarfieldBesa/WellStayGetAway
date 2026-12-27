<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->string('ical_token', 64)->nullable()->unique()->after('slug');
            $table->decimal('nightly_rate', 10, 2)->nullable()->after('price');
        });

        Schema::create('channel_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 32)->index(); // airbnb, booking_com, vrbo, other
            $table->string('name', 120);
            $table->text('ical_import_url')->nullable();
            $table->string('webhook_token', 64)->unique();
            $table->boolean('is_active')->default(true);
            $table->string('last_sync_status', 24)->default('never'); // never, success, error
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedInteger('last_synced_events')->default(0);
            $table->text('last_sync_error')->nullable();
            $table->timestamps();
        });

        Schema::create('calendar_blocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_connection_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 32)->index(); // airbnb, booking_com, vrbo, direct, manual
            $table->string('external_uid', 191)->nullable()->index();
            $table->string('guest_name', 160)->nullable();
            $table->string('summary', 200);
            $table->date('start_date')->index(); // Check-in (inclusive)
            $table->date('end_date')->index();   // Check-out (exclusive, standard hotel/iCal convention)
            $table->string('status', 24)->default('confirmed')->index(); // confirmed, blocked, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['property_id', 'start_date', 'end_date']);
        });

        Schema::table('inquiries', function (Blueprint $table): void {
            $table->date('check_in')->nullable()->after('phone');
            $table->date('check_out')->nullable()->after('check_in');
            $table->unsignedTinyInteger('guests')->nullable()->after('check_out');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->dropColumn(['check_in', 'check_out', 'guests']);
        });

        Schema::dropIfExists('calendar_blocks');
        Schema::dropIfExists('channel_connections');

        Schema::table('properties', function (Blueprint $table): void {
            $table->dropColumn(['ical_token', 'nightly_rate']);
        });
    }
};
