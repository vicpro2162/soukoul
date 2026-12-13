<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AdmissionApplication extends Model
{
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_NEEDS_INFORMATION = 'needs_information';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_ENROLLED = 'enrolled';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'academic_year_id',
        'school_class_id',
        'status',
        'tracking_code_hash',
        'tracking_expires_at',
        'email_verified_at',
        'active_email',
        'submitted_at',
        'decided_at',
        'information_requested_at',
        'processed_by',
        'public_message',
    ];

    protected function casts(): array
    {
        return [
            'tracking_expires_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'information_requested_at' => 'datetime',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING_VERIFICATION => 'Vérification de l’adresse e-mail',
            self::STATUS_SUBMITTED => 'Soumis',
            self::STATUS_NEEDS_INFORMATION => 'À compléter',
            self::STATUS_UNDER_REVIEW => 'En examen',
            self::STATUS_ACCEPTED => 'Accepté',
            self::STATUS_REJECTED => 'Refusé',
            self::STATUS_ENROLLED => 'Inscrit',
        ];
    }

    public function scopeTrackable(Builder $query): Builder
    {
        return $query->whereNotNull('email_verified_at')
            ->where(function (Builder $query): void {
                $query->whereNull('tracking_expires_at')
                    ->orWhere('tracking_expires_at', '>', now());
            });
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function history(): HasMany
    {
        return $this->hasMany(AdmissionApplicationHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(AdmissionAttachment::class)->latest('id');
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }
}
