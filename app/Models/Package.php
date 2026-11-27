<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Package extends Model
{
    protected $fillable = [
        'operator_id', 'title', 'package_type', 'description', 'inclusions',
        'transport_options', 'itinerary', 'important_notes', 'location', 'price',
        'duration_hours', 'max_guests', 'difficulty', 'image', 'is_available',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'duration_hours' => 'decimal:1',
        'is_available' => 'boolean',
        'inclusions' => 'array',
        'transport_options' => 'array',
        'itinerary' => 'array',
    ];

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function availability()
    {
        return $this->hasMany(PackageAvailability::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /** Keep every experience open for booking from today through next year. */
    public function ensureBookingWindow(): void
    {
        $start = Carbon::today();
        $end = $start->copy()->addYear();
        $rows = [];

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $rows[] = [
                'package_id' => $this->id,
                'available_date' => $date->toDateString(),
                'slots_total' => $this->max_guests,
                'slots_booked' => 0,
                'is_blocked' => false,
            ];
        }

        DB::table('package_availability')->insertOrIgnore($rows);
    }
}
