<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackageAvailability extends Model
{
    protected $table = 'package_availability';

    public $timestamps = false;

    protected $fillable = [
        'package_id', 'available_date', 'slots_total', 'slots_booked', 'is_blocked',
    ];

    protected $casts = [
        'available_date' => 'date',
        'is_blocked' => 'boolean',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function remainingSlots(): int
    {
        return max(0, $this->slots_total - $this->slots_booked);
    }
}
