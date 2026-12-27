<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->string('currency', 8)->default('PHP')->after('status');
            $table->string('barangay', 120)->nullable()->after('address');
            $table->string('country', 64)->default('Philippines')->after('zip_code');
            $table->unsignedInteger('area_sqm')->nullable()->after('area_sqft');
            $table->decimal('cleaning_fee', 10, 2)->nullable()->after('nightly_rate');
            $table->decimal('security_deposit', 10, 2)->nullable()->after('cleaning_fee');
            $table->unsignedTinyInteger('min_nights')->default(1)->after('security_deposit');
            $table->string('check_in_time', 16)->default('14:00')->after('min_nights');
            $table->string('check_out_time', 16)->default('12:00')->after('check_in_time');
            $table->text('house_rules')->nullable()->after('description');
            $table->text('landmarks')->nullable()->after('house_rules');
            $table->string('host_contact_phone', 40)->nullable()->after('landmarks');
        });

        // Keep previously seeded international demo listings in USD while all new PH listings default to PHP
        DB::table('properties')
            ->whereIn('city', ['Ravello', 'New York', 'Kyoto', 'Aspen', 'Lisbon', 'Joshua Tree', 'Oxfordshire', 'Bellagio'])
            ->update(['currency' => 'USD', 'country' => 'International']);
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropColumn([
                'currency',
                'barangay',
                'country',
                'area_sqm',
                'cleaning_fee',
                'security_deposit',
                'min_nights',
                'check_in_time',
                'check_out_time',
                'house_rules',
                'landmarks',
                'host_contact_phone',
            ]);
        });
    }
};
