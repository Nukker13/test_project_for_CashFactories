<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiceRoll extends Model
{
    public $timestamps = false;

    protected $fillable = ['date', 'value', 'rolled_at'];

    protected function casts(): array
    {
        return ['rolled_at' => 'immutable_datetime', 'value' => 'integer'];
    }
}
