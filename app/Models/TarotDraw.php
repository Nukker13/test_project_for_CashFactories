<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarotDraw extends Model
{
    public $timestamps = false;

    protected $fillable = ['date', 'card_key', 'reversed', 'drawn_at'];

    protected function casts(): array
    {
        return ['reversed' => 'boolean', 'drawn_at' => 'immutable_datetime'];
    }
}
