<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('channel_connections', function (Blueprint $table): void {
            $table->string('external_listing_url', 500)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('channel_connections', function (Blueprint $table): void {
            $table->dropColumn('external_listing_url');
        });
    }
};
