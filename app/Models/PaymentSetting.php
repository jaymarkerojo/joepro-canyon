<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    protected $fillable = [
        'operator_id', 'bank_name', 'account_name', 'account_number', 'qr_image',
    ];

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
