<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('package_availability', function (Blueprint $table) {
            $table->boolean('is_blocked')->default(false)->after('slots_booked');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedTinyInteger('tourist_reschedule_count')->default(0)->after('status');
        });

        // Existing packages receive a one-year booking window immediately.
        // Operators can later block any individual day without removing it.
        $start = Carbon::today();
        $end = $start->copy()->addYear();
        DB::table('packages')->orderBy('id')->each(function (object $package) use ($start, $end): void {
            $rows = [];
            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                $rows[] = [
                    'package_id' => $package->id,
                    'available_date' => $date->toDateString(),
                    'slots_total' => $package->max_guests,
                    'slots_booked' => 0,
                    'is_blocked' => false,
                ];
            }
            DB::table('package_availability')->insertOrIgnore($rows);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('tourist_reschedule_count'));
        Schema::table('package_availability', fn (Blueprint $table) => $table->dropColumn('is_blocked'));
    }
};
