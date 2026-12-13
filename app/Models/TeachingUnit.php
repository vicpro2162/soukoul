<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeachingUnit extends Model
{
    protected $fillable = [
        'school_class_id',
        'name',
        'credits',
        'semester_number',
    ];

    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'semester_number' => 'integer',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }
}
