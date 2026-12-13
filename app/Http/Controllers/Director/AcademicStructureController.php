<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicYearRequest;
use App\Http\Requests\FormationRequest;
use App\Http\Requests\RoomRequest;
use App\Http\Requests\SchoolClassRequest;
use App\Http\Requests\SemesterRequest;
use App\Models\AcademicYear;
use App\Models\Formation;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\TeachingAssignment;
use App\Models\TeachingUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AcademicStructureController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard/StructurePedagogique', [
            'academicYears' => AcademicYear::with('semesters')->orderByDesc('start_date')->get(),
            'formations' => Formation::with('classes.defaultRoom')->orderBy('name')->get(),
            'rooms' => Room::query()->orderBy('building')->orderBy('code')->get(),
            'teachingUnits' => TeachingUnit::with(['schoolClass.formation', 'subjects'])
                ->orderBy('name')
                ->get(),
            'students' => Student::query()
                ->with('user:id,name')
                ->orderBy('student_number')
                ->get(['id', 'user_id', 'student_number'])
                ->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'student_number' => $student->student_number,
                    'name' => $student->user->name,
                ])
                ->all(),
            'enrollments' => StudentEnrollment::query()
                ->with([
                    'student:id,user_id,student_number',
                    'student.user:id,name',
                    'schoolClass:id,formation_id,level',
                    'schoolClass.formation:id,name',
                    'academicYear:id,label',
                ])
                ->orderByDesc('enrolled_at')
                ->get()
                ->map(fn (StudentEnrollment $enrollment): array => [
                    'id' => $enrollment->id,
                    'student_number' => $enrollment->student->student_number,
                    'student_name' => $enrollment->student->user->name,
                    'class_name' => $enrollment->schoolClass->formation->name.' — '.$enrollment->schoolClass->level,
                    'academic_year' => $enrollment->academicYear->label,
                    'enrolled_at' => $enrollment->enrolled_at->format('d/m/Y'),
                ])
                ->all(),
            'professors' => User::query()
                ->where('is_active', true)
                ->where(function (Builder $query): void {
                    $query->whereHas('roles', fn (Builder $roles): Builder => $roles
                        ->where('name', 'professeur')
                        ->where('guard_name', 'web'))
                        ->orWhereHas('groups.roles', fn (Builder $roles): Builder => $roles
                            ->where('name', 'professeur')
                            ->where('guard_name', 'web'));
                })
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $professor): array => [
                    'id' => $professor->id,
                    'name' => $professor->name,
                ])
                ->all(),
            'teachingAssignments' => TeachingAssignment::query()
                ->with([
                    'subject:id,teaching_unit_id,name',
                    'subject.teachingUnit:id,school_class_id,name,semester_number',
                    'subject.teachingUnit.schoolClass:id,formation_id,level',
                    'subject.teachingUnit.schoolClass.formation:id,name',
                    'professor:id,name',
                ])
                ->orderBy('id')
                ->get()
                ->map(fn (TeachingAssignment $assignment): array => [
                    'id' => $assignment->id,
                    'subject_id' => $assignment->subject_id,
                    'professor_id' => $assignment->professor_id,
                    'subject_label' => $assignment->subject->name,
                    'teaching_unit_label' => $assignment->subject->teachingUnit->name,
                    'class_label' => $assignment->subject->teachingUnit->schoolClass->formation->name
                        .' — '.$assignment->subject->teachingUnit->schoolClass->level,
                    'professor_name' => $assignment->professor->name,
                ])
                ->all(),
            'success' => session('success'),
        ]);
    }

    public function storeAcademicYear(AcademicYearRequest $request): RedirectResponse
    {
        AcademicYear::create($request->validated());

        return to_route('academic-structure.index')->with('success', 'Année académique créée.');
    }

    public function updateAcademicYear(AcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->update($request->validated());

        return to_route('academic-structure.index')->with('success', 'Année académique mise à jour.');
    }

    public function destroyAcademicYear(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->semesters()->exists()) {
            throw ValidationException::withMessages([
                'catalog' => 'Supprimez d’abord les semestres de cette année académique.',
            ]);
        }

        $academicYear->delete();

        return to_route('academic-structure.index')->with('success', 'Année académique supprimée.');
    }

    public function storeSemester(SemesterRequest $request): RedirectResponse
    {
        Semester::create($request->validated());

        return to_route('academic-structure.index')->with('success', 'Semestre créé.');
    }

    public function updateSemester(SemesterRequest $request, Semester $semester): RedirectResponse
    {
        $semester->update($request->validated());

        return to_route('academic-structure.index')->with('success', 'Semestre mis à jour.');
    }

    public function destroySemester(Semester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester): void {
            $lockedSemester = Semester::query()->lockForUpdate()->find($semester->getKey());

            if (! $lockedSemester) {
                throw ValidationException::withMessages([
                    'catalog' => 'Ce semestre n’existe plus.',
                ]);
            }

            if ($lockedSemester->teachingSessions()->exists()) {
                throw ValidationException::withMessages([
                    'catalog' => 'Supprimez d’abord les séances liées à ce semestre.',
                ]);
            }

            $lockedSemester->delete();
        });

        return to_route('academic-structure.index')->with('success', 'Semestre supprimé.');
    }

    public function storeFormation(FormationRequest $request): RedirectResponse
    {
        Formation::create($request->validated());

        return to_route('academic-structure.index')->with('success', 'Formation créée.');
    }

    public function updateFormation(FormationRequest $request, Formation $formation): RedirectResponse
    {
        $formation->update($request->validated());

        return to_route('academic-structure.index')->with('success', 'Formation mise à jour.');
    }

    public function destroyFormation(Formation $formation): RedirectResponse
    {
        if ($formation->classes()->exists()) {
            throw ValidationException::withMessages([
                'catalog' => 'Supprimez d’abord les classes de cette formation.',
            ]);
        }

        $formation->delete();

        return to_route('academic-structure.index')->with('success', 'Formation supprimée.');
    }

    public function storeSchoolClass(SchoolClassRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $this->lockDefaultRoom($validated['default_room_id']);
            SchoolClass::create($validated);
        });

        return to_route('academic-structure.index')->with('success', 'Classe créée.');
    }

    public function updateSchoolClass(SchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $schoolClass): void {
            $this->lockDefaultRoom($validated['default_room_id']);
            $schoolClass->update($validated);
        });

        return to_route('academic-structure.index')->with('success', 'Classe mise à jour.');
    }

    public function destroySchoolClass(SchoolClass $schoolClass): RedirectResponse
    {
        if ($schoolClass->teachingUnits()->exists()) {
            throw ValidationException::withMessages([
                'catalog' => 'Supprimez d’abord les unités d’enseignement de cette classe.',
            ]);
        }

        $schoolClass->delete();

        return to_route('academic-structure.index')->with('success', 'Classe supprimée.');
    }

    public function storeRoom(RoomRequest $request): RedirectResponse
    {
        Room::create($request->validated());

        return to_route('academic-structure.index')->with('success', 'Salle créée.');
    }

    public function updateRoom(RoomRequest $request, Room $room): RedirectResponse
    {
        $room->update($request->validated());

        return to_route('academic-structure.index')->with('success', 'Salle mise à jour.');
    }

    public function destroyRoom(Room $room): RedirectResponse
    {
        DB::transaction(function () use ($room): void {
            $lockedRoom = Room::query()->lockForUpdate()->find($room->getKey());

            if (! $lockedRoom) {
                throw ValidationException::withMessages([
                    'catalog' => 'Cette salle n’existe plus.',
                ]);
            }

            if ($lockedRoom->defaultClasses()->exists()) {
                throw ValidationException::withMessages([
                    'catalog' => 'Cette salle est définie par défaut pour une ou plusieurs classes.',
                ]);
            }

            if ($lockedRoom->teachingSessions()->exists()) {
                throw ValidationException::withMessages([
                    'catalog' => 'Cette salle est utilisée par une ou plusieurs séances.',
                ]);
            }

            $lockedRoom->delete();
        });

        return to_route('academic-structure.index')->with('success', 'Salle supprimée.');
    }

    private function lockDefaultRoom(int $roomId): void
    {
        if (! Room::query()->lockForUpdate()->find($roomId)) {
            throw ValidationException::withMessages([
                'default_room_id' => 'Choisissez une salle existante.',
            ]);
        }
    }
}
