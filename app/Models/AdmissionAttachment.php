<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionAttachment extends Model
{
    protected $fillable = [
        'admission_application_id',
        'uploaded_by_user_id',
        'type',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'is_requested_response',
    ];

    protected function casts(): array
    {
        return [
            'is_requested_response' => 'boolean',
            'size' => 'integer',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
