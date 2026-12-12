<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HabitCheck extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['habit_id', 'date'];
}
