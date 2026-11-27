<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewReply extends Model
{
    // The table stores only created_at, not Laravel's default updated_at column.
    public $timestamps = false;

    protected $fillable = ['review_id', 'operator_id', 'reply'];

    public function review()
    {
        return $this->belongsTo(Review::class);
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
