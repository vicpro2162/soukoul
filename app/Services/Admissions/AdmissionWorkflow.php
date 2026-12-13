<?php

namespace App\Services\Admissions;

use App\Models\AdmissionApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdmissionWorkflow
{
    private const TRANSITIONS = [
        AdmissionApplication::STATUS_SUBMITTED => [
            AdmissionApplication::STATUS_UNDER_REVIEW,
        ],
        AdmissionApplication::STATUS_UNDER_REVIEW => [
            AdmissionApplication::STATUS_NEEDS_INFORMATION,
            AdmissionApplication::STATUS_ACCEPTED,
            AdmissionApplication::STATUS_REJECTED,
        ],
        AdmissionApplication::STATUS_NEEDS_INFORMATION => [
            AdmissionApplication::STATUS_UNDER_REVIEW,
        ],
    ];

    public static function availableTransitions(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }

    public function transition(
        AdmissionApplication $application,
        string $nextStatus,
        User $actor,
        ?string $message,
    ): AdmissionApplication {
        return DB::transaction(function () use ($application, $nextStatus, $actor, $message): AdmissionApplication {
            $current = AdmissionApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (! in_array($nextStatus, self::availableTransitions($current->status), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Cette transition de statut n’est pas autorisée.',
                ]);
            }

            if (
                $current->status === AdmissionApplication::STATUS_NEEDS_INFORMATION
                && $nextStatus === AdmissionApplication::STATUS_UNDER_REVIEW
                && ! $current->attachments()->where('is_requested_response', true)->exists()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Le candidat doit déposer au moins une pièce demandée avant la reprise de l’examen.',
                ]);
            }

            if ($nextStatus === AdmissionApplication::STATUS_NEEDS_INFORMATION && blank($message)) {
                throw ValidationException::withMessages([
                    'public_message' => 'Précisez les pièces ou informations à fournir au candidat.',
                ]);
            }

            $previousStatus = $current->status;
            $now = now();

            $current->forceFill([
                'status' => $nextStatus,
                'public_message' => $message,
                'processed_by' => $actor->id,
                'information_requested_at' => $nextStatus === AdmissionApplication::STATUS_NEEDS_INFORMATION
                    ? $now
                    : null,
                'decided_at' => in_array($nextStatus, [
                    AdmissionApplication::STATUS_ACCEPTED,
                    AdmissionApplication::STATUS_REJECTED,
                ], true) ? $now : null,
                'tracking_expires_at' => in_array($nextStatus, [
                    AdmissionApplication::STATUS_ACCEPTED,
                    AdmissionApplication::STATUS_REJECTED,
                ], true) ? $now->copy()->addMonths(12) : $current->tracking_expires_at,
                // Une décision négative libère l’adresse pour une nouvelle demande sur cette année.
                'active_email' => $nextStatus === AdmissionApplication::STATUS_REJECTED
                    ? null
                    : $current->active_email,
            ])->save();

            $current->history()->create([
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'public_message' => $message,
                'changed_by_user_id' => $actor->id,
                'created_at' => $now,
            ]);

            return $current->refresh();
        });
    }
}
