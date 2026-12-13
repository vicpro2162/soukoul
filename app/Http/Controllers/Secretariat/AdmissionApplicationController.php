<?php

namespace App\Http\Controllers\Secretariat;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewAdmissionApplicationRequest;
use App\Mail\AdmissionStatusUpdated;
use App\Mail\StudentTemporaryCredentials;
use App\Models\AdmissionApplication;
use App\Models\AdmissionAttachment;
use App\Models\Student;
use App\Services\Admissions\AdmissionWorkflow;
use App\Services\Admissions\StudentEnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmissionApplicationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Secretariat/Admissions/Index', [
            'applications' => AdmissionApplication::query()
                ->with([
                    'academicYear:id,label',
                    'schoolClass:id,formation_id,level',
                    'schoolClass.formation:id,name',
                    'student:id,admission_application_id,student_number',
                ])
                ->where('status', '!=', AdmissionApplication::STATUS_PENDING_VERIFICATION)
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->through(fn (AdmissionApplication $application): array => [
                    'id' => $application->id,
                    'firstName' => $application->first_name,
                    'lastName' => $application->last_name,
                    'email' => $application->email,
                    'status' => AdmissionApplication::statusLabels()[$application->status],
                    'academicYear' => $application->academicYear->label,
                    'schoolClass' => $application->schoolClass->formation->name.' — '.$application->schoolClass->level,
                    'studentNumber' => $application->student?->student_number,
                    'submittedAt' => $application->submitted_at?->format('d/m/Y H:i'),
                ]),
            'status' => session('status'),
        ]);
    }

    public function show(AdmissionApplication $admissionApplication): Response
    {
        $application = $admissionApplication->load([
            'academicYear:id,label',
            'schoolClass:id,formation_id,level',
            'schoolClass.formation:id,name',
            'history.changedBy:id,name',
            'attachments:id,admission_application_id,type,original_name,mime_type,size,created_at',
            'student.user:id,name,email',
        ]);

        return Inertia::render('Secretariat/Admissions/Show', [
            'application' => [
                'id' => $application->id,
                'firstName' => $application->first_name,
                'lastName' => $application->last_name,
                'email' => $application->email,
                'status' => $application->status,
                'statusLabel' => AdmissionApplication::statusLabels()[$application->status],
                'academicYear' => $application->academicYear->label,
                'schoolClass' => $application->schoolClass->formation->name.' — '.$application->schoolClass->level,
                'publicMessage' => $application->public_message,
                'submittedAt' => $application->submitted_at?->format('d/m/Y H:i'),
                'decidedAt' => $application->decided_at?->format('d/m/Y H:i'),
                'history' => $application->history->map(fn ($entry): array => [
                    'fromStatus' => $entry->from_status
                        ? AdmissionApplication::statusLabels()[$entry->from_status]
                        : null,
                    'toStatus' => AdmissionApplication::statusLabels()[$entry->to_status],
                    'message' => $entry->public_message,
                    'changedBy' => $entry->changedBy?->name,
                    'createdAt' => $entry->created_at->format('d/m/Y H:i'),
                ]),
                'attachments' => $application->attachments->map(fn (AdmissionAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'type' => $attachment->type,
                    'name' => $attachment->original_name,
                    'size' => $attachment->size,
                    'downloadUrl' => route('secretariat.admissions.attachments.download', [
                        'admissionApplication' => $application->id,
                        'attachment' => $attachment->id,
                    ]),
                ]),
                'student' => $application->student ? [
                    'studentNumber' => $application->student->student_number,
                    'credentialsSentAt' => $application->student->credentials_sent_at?->format('d/m/Y H:i'),
                ] : null,
            ],
            'transitions' => collect(AdmissionWorkflow::availableTransitions($application->status))
                ->map(fn (string $status): array => [
                    'value' => $status,
                    'label' => AdmissionApplication::statusLabels()[$status],
                ])
                ->values(),
            'canConvert' => $application->status === AdmissionApplication::STATUS_ACCEPTED
                && ! $application->student,
            'canResendCredentials' => $application->status === AdmissionApplication::STATUS_ENROLLED
                && $application->student
                && ! $application->student->credentials_sent_at,
            'statusMessage' => session('status'),
        ]);
    }

    public function updateStatus(
        ReviewAdmissionApplicationRequest $request,
        AdmissionApplication $admissionApplication,
        AdmissionWorkflow $workflow,
    ): RedirectResponse {
        $application = $workflow->transition(
            $admissionApplication,
            $request->validated('status'),
            $request->user(),
            $request->validated('public_message'),
        );

        Mail::to($application->email)->send(new AdmissionStatusUpdated(
            $application->first_name,
            AdmissionApplication::statusLabels()[$application->status],
            $application->public_message,
        ));

        return to_route('secretariat.admissions.show', $application)
            ->with('status', 'Le statut du dossier a été mis à jour.');
    }

    public function downloadAttachment(
        AdmissionApplication $admissionApplication,
        AdmissionAttachment $attachment,
    ): StreamedResponse {
        abort_unless($attachment->admission_application_id === $admissionApplication->id, 404);

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            $attachment->original_name,
        );
    }

    public function convert(
        Request $request,
        AdmissionApplication $admissionApplication,
        StudentEnrollmentService $enrollment,
    ): RedirectResponse {
        $result = $enrollment->convert($admissionApplication, $request->user());
        $student = $result['student'];

        Mail::to($student->user->email)->send(new StudentTemporaryCredentials(
            $student->user->name,
            $student->student_number,
            $result['temporaryPassword'],
        ));

        $student->forceFill(['credentials_sent_at' => now()])->save();

        return to_route('secretariat.admissions.show', $admissionApplication)
            ->with('status', 'Le compte étudiant et l’inscription ont été créés. Les identifiants ont été envoyés par e-mail.');
    }

    public function resendCredentials(
        AdmissionApplication $admissionApplication,
        StudentEnrollmentService $enrollment,
    ): RedirectResponse {
        abort_unless($admissionApplication->status === AdmissionApplication::STATUS_ENROLLED, 404);

        $student = Student::query()
            ->where('admission_application_id', $admissionApplication->id)
            ->with('user')
            ->firstOrFail();
        $temporaryPassword = $enrollment->issueReplacementPassword($student);

        Mail::to($student->user->email)->send(new StudentTemporaryCredentials(
            $student->user->name,
            $student->student_number,
            $temporaryPassword,
        ));

        $student->forceFill(['credentials_sent_at' => now()])->save();

        return to_route('secretariat.admissions.show', $admissionApplication)
            ->with('status', 'Un nouveau mot de passe provisoire a été envoyé par e-mail.');
    }
}
