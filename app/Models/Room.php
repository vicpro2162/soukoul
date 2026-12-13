<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'building',
        'code',
        'type',
    ];

    public function defaultClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'default_room_id');
    }

    public function teachingSessions(): HasMany
    {
        return $this->hasMany(TeachingSession::class);
    }
}
