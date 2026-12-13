<?php

namespace App\Http\Controllers\Admissions;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdmissionApplicationRequest;
use App\Mail\AdmissionTrackingCode;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Services\Admissions\AttachmentStorageService;
use App\Services\Admissions\TrackingCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PublicAdmissionController extends Controller
{
    // Ce message identique évite de révéler si l’adresse possède déjà un dossier.
    private const GENERIC_RESPONSE = 'Votre demande est prise en compte. Si un message peut être envoyé, vous le recevrez par e-mail. Pour toute question, contactez le secrétariat.';

    public function create(): Response
    {
        return Inertia::render('Admissions/PreRegister', [
            'academicYears' => AcademicYear::query()
                ->orderByDesc('start_date')
                ->get(['id', 'label']),
            'schoolClasses' => SchoolClass::query()
                ->with('formation:id,name')
                ->where('is_published', true)
                ->whereHas('formation', fn ($query) => $query->where('is_published', true))
                ->orderBy('level')
                ->get(['id', 'formation_id', 'level'])
                ->map(fn (SchoolClass $schoolClass): array => [
                    'id' => $schoolClass->id,
                    'label' => $schoolClass->formation->name.' — '.$schoolClass->level,
                ]),
            'status' => session('status'),
        ]);
    }

    public function store(
        StoreAdmissionApplicationRequest $request,
        AttachmentStorageService $attachments,
        TrackingCodeService $codes,
    ): RedirectResponse {
        $validated = $request->validated();
        $uploadedFiles = $validated['attachments'] ?? [];
        unset($validated['attachments']);

        $email = Str::lower($validated['email']);
        $activeApplication = AdmissionApplication::query()
            ->where('academic_year_id', $validated['academic_year_id'])
            ->where('active_email', $email)
            ->first();

        if ($activeApplication) {
            if ($activeApplication->tracking_expires_at?->isPast()) {
                return to_route('admissions.create')->with('status', self::GENERIC_RESPONSE);
            }

            $code = $codes->generate();
            $activeApplication->forceFill([
                'tracking_code_hash' => $codes->hash($code),
            ])->save();

            Mail::to($email)->send(new AdmissionTrackingCode(
                $activeApplication->first_name,
                $code,
            ));

            return to_route('admissions.create')->with('status', self::GENERIC_RESPONSE);
        }

        $code = $codes->generate();
        $application = AdmissionApplication::create([
            ...$validated,
            'email' => $email,
            'status' => AdmissionApplication::STATUS_PENDING_VERIFICATION,
            'tracking_code_hash' => $codes->hash($code),
        ]);

        if ($uploadedFiles !== []) {
            $attachments->store($application, $uploadedFiles, null, false);
        }

        $verificationUrl = URL::temporarySignedRoute(
            'admissions.verification.confirm',
            now()->addHour(),
            ['admissionApplication' => $application->id],
        );

        Mail::to($email)->send(new AdmissionTrackingCode(
            $application->first_name,
            $code,
            $verificationUrl,
        ));

        return to_route('admissions.create')->with('status', self::GENERIC_RESPONSE);
    }

    public function verify(
        Request $request,
        AdmissionApplication $admissionApplication,
    ): RedirectResponse {
        $yearId = $admissionApplication->academic_year_id;
        $result = DB::transaction(function () use ($admissionApplication, $yearId): array {
            AcademicYear::query()->lockForUpdate()->findOrFail($yearId);
            $application = AdmissionApplication::query()
                ->lockForUpdate()
                ->findOrFail($admissionApplication->id);

            if ($application->email_verified_at) {
                return ['application' => $application, 'cleanup' => []];
            }

            if ($application->status !== AdmissionApplication::STATUS_PENDING_VERIFICATION) {
                abort(404);
            }

            $existingApplication = AdmissionApplication::query()
                ->where('academic_year_id', $application->academic_year_id)
                ->where('active_email', $application->email)
                ->whereKeyNot($application->id)
                ->lockForUpdate()
                ->first();

            if ($existingApplication) {
                $existingApplication->forceFill([
                    'tracking_code_hash' => $application->tracking_code_hash,
                ])->save();

                $paths = $application->attachments()
                    ->get(['disk', 'path'])
                    ->map(fn ($attachment): array => [
                        'disk' => $attachment->disk,
                        'path' => $attachment->path,
                    ])
                    ->all();

                $application->delete();

                return ['application' => $existingApplication, 'cleanup' => $paths];
            }

            $now = now();
            $application->forceFill([
                'email_verified_at' => $now,
                'active_email' => $application->email,
                'status' => AdmissionApplication::STATUS_SUBMITTED,
                'submitted_at' => $now,
            ])->save();

            $application->history()->create([
                'from_status' => null,
                'to_status' => AdmissionApplication::STATUS_SUBMITTED,
                'created_at' => $now,
            ]);

            return ['application' => $application, 'cleanup' => []];
        });

        foreach ($result['cleanup'] as $file) {
            Storage::disk($file['disk'])->delete($file['path']);
        }

        $request->session()->put([
            'admissions.application_id' => $result['application']->id,
            'admissions.tracking_code_hash' => $result['application']->tracking_code_hash,
        ]);

        return to_route('admissions.track.show')->with(
            'status',
            'Adresse confirmée. Votre dossier est enregistré; conservez le code de suivi reçu par e-mail.',
        );
    }

    public function resendVerification(Request $request, TrackingCodeService $codes): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $application = AdmissionApplication::query()
            ->where('email', $email)
            ->where('academic_year_id', $validated['academic_year_id'])
            ->where('status', AdmissionApplication::STATUS_PENDING_VERIFICATION)
            ->first();

        if ($application) {
            $code = $codes->generate();
            $application->forceFill([
                'tracking_code_hash' => $codes->hash($code),
            ])->save();

            $verificationUrl = URL::temporarySignedRoute(
                'admissions.verification.confirm',
                now()->addHour(),
                ['admissionApplication' => $application->id],
            );

            Mail::to($email)->send(new AdmissionTrackingCode(
                $application->first_name,
                $code,
                $verificationUrl,
            ));
        }

        return to_route('admissions.create')->with('status', self::GENERIC_RESPONSE);
    }
}
