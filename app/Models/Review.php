<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'booking_id', 'tourist_id', 'package_id', 'rating', 'comment',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function tourist()
    {
        return $this->belongsTo(User::class, 'tourist_id');
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function replies()
    {
        return $this->hasMany(ReviewReply::class);
    }
}
