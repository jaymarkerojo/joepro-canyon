<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'role', 'first_name', 'last_name', 'full_name', 'email', 'password_hash', 'phone', 'status',
        'reset_token', 'reset_token_expiry',
    ];

    protected $hidden = [
        'password_hash', 'reset_token', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'reset_token_expiry' => 'datetime',
        ];
    }

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function packages()
    {
        return $this->hasMany(Package::class, 'operator_id');
    }

    public function touristBookings()
    {
        return $this->hasMany(Booking::class, 'tourist_id');
    }

    public function operatorBookings()
    {
        return $this->hasMany(Booking::class, 'operator_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'tourist_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function paymentSetting()
    {
        return $this->hasOne(PaymentSetting::class, 'operator_id');
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function isTourist(): bool
    {
        return $this->role === 'tourist';
    }
}
