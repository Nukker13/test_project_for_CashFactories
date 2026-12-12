<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Habit extends Model
{
    protected $fillable = ['name', 'name_normalized'];

    public function checks(): HasMany
    {
        return $this->hasMany(HabitCheck::class);
    }
}
