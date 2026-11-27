<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->string('package_type', 30)->default('standard')->after('title');
            $table->json('inclusions')->nullable()->after('description');
            $table->json('transport_options')->nullable()->after('inclusions');
            $table->json('itinerary')->nullable()->after('transport_options');
            $table->text('important_notes')->nullable()->after('itinerary');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('transport_vehicle', 30)->nullable()->after('num_guests');
            $table->string('transport_trip', 20)->nullable()->after('transport_vehicle');
            $table->decimal('transport_fee', 10, 2)->default(0)->after('transport_trip');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['transport_vehicle', 'transport_trip', 'transport_fee']);
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn([
                'package_type',
                'inclusions',
                'transport_options',
                'itinerary',
                'important_notes',
            ]);
        });
    }
};
