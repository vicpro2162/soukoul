<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeachingSessionRequest;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use App\Models\TeachingSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TeachingSessionController extends Controller
{
    private const DAY_LABELS = [
        1 => 'Lundi',
        2 => 'Mardi',
        3 => 'Mercredi',
        4 => 'Jeudi',
        5 => 'Vendredi',
        6 => 'Samedi',
    ];

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);
        $selectedSemesterId = isset($validated['semester_id'])
            ? (int) $validated['semester_id']
            : null;

        $semesters = Semester::query()
            ->join('academic_years', 'academic_years.id', '=', 'semesters.academic_year_id')
            ->orderByDesc('academic_years.start_date')
            ->orderBy('semesters.number')
            ->select('semesters.*')
            ->with('academicYear:id,label')
            ->get()
            ->map(fn (Semester $semester): array => [
                'id' => $semester->id,
                'number' => $semester->number,
                'label' => $semester->academicYear->label.' — Semestre '.$semester->number,
            ])
            ->all();

        $classes = SchoolClass::query()
            ->with([
                'formation:id,name',
                'defaultRoom:id,building,code',
            ])
            ->orderBy('formation_id')
            ->orderBy('level')
            ->get(['id', 'formation_id', 'default_room_id', 'level'])
            ->map(fn (SchoolClass $schoolClass): array => [
                'id' => $schoolClass->id,
                'formationName' => $schoolClass->formation->name,
                'level' => $schoolClass->level,
                'defaultRoomId' => $schoolClass->default_room_id,
                'label' => $schoolClass->formation->name.' — '.$schoolClass->level,
            ])
            ->all();

        $teachingAssignments = TeachingAssignment::query()
            ->whereHas('professor', function (Builder $professors): void {
                $professors->where('is_active', true)
                    ->where(function (Builder $roles): void {
                        $roles->whereHas('roles', fn (Builder $directRoles): Builder => $directRoles
                            ->where('name', 'professeur')
                            ->where('guard_name', 'web'))
                            ->orWhereHas('groups.roles', fn (Builder $groupRoles): Builder => $groupRoles
                                ->where('name', 'professeur')
                                ->where('guard_name', 'web'));
                    });
            })
            ->with([
                'subject:id,teaching_unit_id,name',
                'subject.teachingUnit:id,school_class_id',
                'professor:id,name',
            ])
            ->orderBy('id')
            ->get()
            ->map(fn (TeachingAssignment $assignment): array => [
                'id' => $assignment->id,
                'schoolClassId' => $assignment->subject->teachingUnit->school_class_id,
                'subjectName' => $assignment->subject->name,
                'professorName' => $assignment->professor->name,
            ])
            ->all();

        $rooms = Room::query()
            ->orderBy('building')
            ->orderBy('code')
            ->get(['id', 'building', 'code'])
            ->map(fn (Room $room): array => [
                'id' => $room->id,
                'label' => $room->building.' — '.$room->code,
            ])
            ->all();

        $sessions = $selectedSemesterId === null
            ? []
            : TeachingSession::query()
                ->with([
                    'schoolClass.formation:id,name',
                    'teachingAssignment.subject:id,name',
                    'teachingAssignment.professor:id,name',
                    'room:id,building,code',
                ])
                ->where('semester_id', $selectedSemesterId)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->map(fn (TeachingSession $session): array => [
                    'id' => $session->id,
                    'dayLabel' => self::DAY_LABELS[$session->day_of_week],
                    'startTime' => substr($session->start_time, 0, 5),
                    'endTime' => substr($session->end_time, 0, 5),
                    'sessionType' => $session->session_type,
                    'classLabel' => $session->schoolClass->formation->name.' — '.$session->schoolClass->level,
                    'subjectName' => $session->teachingAssignment->subject->name,
                    'professorName' => $session->teachingAssignment->professor->name,
                    'roomLabel' => $session->room->building.' — '.$session->room->code,
                ])
                ->all();

        return Inertia::render('Director/Timetable/Index', [
            'semesters' => $semesters,
            'selectedSemesterId' => $selectedSemesterId,
            'classes' => $classes,
            'teachingAssignments' => $teachingAssignments,
            'rooms' => $rooms,
            'sessions' => $sessions,
            'success' => session('success'),
        ]);
    }

    public function store(StoreTeachingSessionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $semester = Semester::query()
                ->lockForUpdate()
                ->findOrFail($validated['semester_id']);
            $teachingAssignment = TeachingAssignment::query()
                ->lockForUpdate()
                ->findOrFail($validated['teaching_assignment_id']);
            $professor = User::query()
                ->with(['roles', 'groups.roles'])
                ->lockForUpdate()
                ->findOrFail($teachingAssignment->professor_id);
            $schoolClass = SchoolClass::query()
                ->lockForUpdate()
                ->findOrFail($validated['school_class_id']);
            $roomId = $validated['room_id'] ?? $schoolClass->default_room_id;

            if (! $roomId) {
                throw ValidationException::withMessages([
                    'room_id' => 'Choisissez une salle; cette classe ne possède pas de salle par défaut.',
                ]);
            }

            $room = Room::query()
                ->lockForUpdate()
                ->findOrFail($roomId);

            $teachingAssignment->load('subject.teachingUnit');

            if (
                (int) $teachingAssignment->subject->teachingUnit->school_class_id !== $schoolClass->id
                || ! $professor->is_active
                || ! $professor->hasRole('professeur', 'web')
            ) {
                throw ValidationException::withMessages([
                    'teaching_assignment_id' => 'La matière doit être affectée à un professeur actif de la classe sélectionnée.',
                ]);
            }

            $conflictingSession = TeachingSession::query()
                ->with([
                    'schoolClass.formation',
                    'teachingAssignment.subject',
                    'teachingAssignment.professor',
                    'room',
                ])
                ->where('semester_id', $semester->id)
                ->where('day_of_week', $validated['day_of_week'])
                ->where('start_time', '<', $validated['end_time'])
                ->where('end_time', '>', $validated['start_time'])
                ->where(function (Builder $conflicts) use ($schoolClass, $room, $professor): void {
                    $conflicts->where('school_class_id', $schoolClass->id)
                        ->orWhere('room_id', $room->id)
                        ->orWhereHas(
                            'teachingAssignment',
                            fn (Builder $assignment): Builder => $assignment
                                ->where('professor_id', $professor->id),
                        );
                })
                ->first();

            if ($conflictingSession) {
                throw ValidationException::withMessages([
                    'start_time' => $this->conflictMessage(
                        $conflictingSession,
                        $schoolClass,
                        $room,
                        $professor,
                    ),
                ]);
            }

            TeachingSession::create([
                ...$validated,
                'room_id' => $room->id,
            ]);
        }, attempts: 3);

        return to_route('timetable.index', ['semester_id' => $validated['semester_id']])
            ->with('success', 'Séance planifiée.');
    }

    private function conflictMessage(
        TeachingSession $conflictingSession,
        SchoolClass $schoolClass,
        Room $room,
        User $professor,
    ): string {
        $existingSession = $conflictingSession->teachingAssignment->subject->name
            .' ('.substr($conflictingSession->start_time, 0, 5)
            .'–'.substr($conflictingSession->end_time, 0, 5).')';

        if ($conflictingSession->school_class_id === $schoolClass->id) {
            $resource = 'La classe '.$schoolClass->formation->name.' — '.$schoolClass->level;
        } elseif ($conflictingSession->teachingAssignment->professor_id === $professor->id) {
            $resource = 'Le professeur '.$professor->name;
        } else {
            $resource = 'La salle '.$room->building.' — '.$room->code;
        }

        return $resource.' est déjà occupé par la séance '.$existingSession.'.';
    }
}
