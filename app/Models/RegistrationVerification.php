<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationVerification extends Model
{
    protected $fillable = ['email', 'code_hash', 'registration_data', 'attempts', 'expires_at'];

    protected $casts = ['registration_data' => 'encrypted:array', 'expires_at' => 'datetime'];
}
