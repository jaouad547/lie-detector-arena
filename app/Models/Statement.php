<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Statement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'ai_verdict' => 'array',
    ];

    public function player()
    {
        return $this->belongsTo(Player::class);
    }
    public function votes()
    {
        return $this->hasMany(Vote::class);
    }
}
