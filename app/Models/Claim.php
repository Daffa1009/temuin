<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Claim extends Model
{
    protected $fillable = ['item_id', 'user_id', 'jawaban', 'status'];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    /** Pengklaim */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
