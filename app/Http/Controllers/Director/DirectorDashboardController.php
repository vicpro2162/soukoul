<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Formation;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DirectorDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
        ]);
        $selectedAcademicYearId = isset($validated['academic_year_id'])
            ? (int) $validated['academic_year_id']
            : null;
        $subjectCount = Subject::query()->count();
        $assignedSubjectCount = TeachingAssignment::query()->count();

        $classDistribution = $selectedAcademicYearId === null
            ? []
            : SchoolClass::query()
                ->with('formation:id,name')
                ->withCount([
                    'studentEnrollments as enrolled_students_count' => fn (Builder $query): Builder => $query
                        ->where('academic_year_id', $selectedAcademicYearId),
                ])
                ->orderBy('formation_id')
                ->orderBy('level')
                ->get(['id', 'formation_id', 'level'])
                ->map(fn (SchoolClass $schoolClass): array => [
                    'id' => $schoolClass->id,
                    'formationName' => $schoolClass->formation->name,
                    'level' => $schoolClass->level,
                    'enrolledStudents' => $schoolClass->enrolled_students_count,
                ])
                ->all();

        return Inertia::render('Dashboard/Directeur', [
            'academicYears' => AcademicYear::query()
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->get(['id', 'label'])
                ->map(fn (AcademicYear $academicYear): array => [
                    'id' => $academicYear->id,
                    'label' => $academicYear->label,
                ])
                ->all(),
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'metrics' => [
                'enrolledStudents' => $selectedAcademicYearId === null
                    ? null
                    : StudentEnrollment::query()
                        ->where('academic_year_id', $selectedAcademicYearId)
                        ->count(),
                'formationCount' => Formation::query()->count(),
                'classCount' => SchoolClass::query()->count(),
                'activeProfessorCount' => User::query()
                    ->where('is_active', true)
                    ->where(function (Builder $query): void {
                        $query->whereHas('roles', fn (Builder $roles): Builder => $roles
                            ->where('name', 'professeur')
                            ->where('guard_name', 'web'))
                            ->orWhereHas('groups.roles', fn (Builder $roles): Builder => $roles
                                ->where('name', 'professeur')
                                ->where('guard_name', 'web'));
                    })
                    ->count(),
                'subjectCount' => $subjectCount,
                'assignedSubjectCount' => $assignedSubjectCount,
                'unassignedSubjectCount' => $subjectCount - $assignedSubjectCount,
            ],
            'classDistribution' => $classDistribution,
        ]);
    }
}
