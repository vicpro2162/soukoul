<?php

namespace App\Http\Controllers\Admissions;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadAdmissionAttachmentsRequest;
use App\Models\AdmissionApplication;
use App\Services\Admissions\AttachmentStorageService;
use App\Services\Admissions\TrackingCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdmissionTrackingController extends Controller
{
    public function show(): Response
    {
        $applicationId = session('admissions.application_id');
        $sessionHash = session('admissions.tracking_code_hash');
        $application = null;

        if (is_numeric($applicationId) && is_string($sessionHash)) {
            $candidate = AdmissionApplication::query()
                ->trackable()
                ->with([
                    'academicYear:id,label',
                    'schoolClass:id,formation_id,level',
                    'schoolClass.formation:id,name',
                    'history',
                ])
                ->find($applicationId);

            if (
                $candidate
                && is_string($candidate->tracking_code_hash)
                && hash_equals($candidate->tracking_code_hash, $sessionHash)
            ) {
                $application = [
                    'firstName' => $candidate->first_name,
                    'lastName' => $candidate->last_name,
                    'academicYear' => $candidate->academicYear->label,
                    'schoolClass' => $candidate->schoolClass->formation->name.' — '.$candidate->schoolClass->level,
                    'status' => AdmissionApplication::statusLabels()[$candidate->status],
                    'publicMessage' => $candidate->public_message,
                    'canUploadDocuments' => $candidate->status === AdmissionApplication::STATUS_NEEDS_INFORMATION,
                    'history' => $candidate->history->map(fn ($entry): array => [
                        'status' => AdmissionApplication::statusLabels()[$entry->to_status],
                        'message' => $entry->public_message,
                        'createdAt' => $entry->created_at->format('d/m/Y H:i'),
                    ]),
                ];
            } else {
                session()->forget([
                    'admissions.application_id',
                    'admissions.tracking_code_hash',
                ]);
                session()->flash('trackingExpired', true);
            }
        }

        return Inertia::render('Admissions/Track', [
            'application' => $application,
            'status' => session('status'),
            'trackingExpired' => session('trackingExpired', false),
            'uploadStatus' => session('uploadStatus'),
        ]);
    }

    public function check(Request $request, TrackingCodeService $codes): RedirectResponse
    {
        $code = strtoupper(trim((string) $request->input('code')));
        $request->merge(['code' => $code]);
        $validated = $request->validate([
            'code' => ['required', 'regex:/^[A-Z2-9]{8}$/'],
        ]);

        $application = AdmissionApplication::query()
            ->trackable()
            ->where('tracking_code_hash', $codes->hash($validated['code']))
            ->first();

        if (! $application) {
            throw ValidationException::withMessages([
                'code' => 'Code invalide ou expiré. Vérifiez le code reçu par e-mail.',
            ]);
        }

        $request->session()->put([
            'admissions.application_id' => $application->id,
            'admissions.tracking_code_hash' => $application->tracking_code_hash,
        ]);

        return to_route('admissions.track.show');
    }

    public function storeAttachments(
        UploadAdmissionAttachmentsRequest $request,
        AttachmentStorageService $attachments,
    ): RedirectResponse {
        $application = AdmissionApplication::query()
            ->trackable()
            ->findOrFail((int) $request->session()->get('admissions.application_id', 0));

        $attachments->store(
            $application,
            $request->validated('attachments'),
            null,
            true,
        );

        return to_route('admissions.track.show')->with(
            'uploadStatus',
            'Les pièces ont été déposées. Le secrétariat reprendra l’examen du dossier.',
        );
    }
}
