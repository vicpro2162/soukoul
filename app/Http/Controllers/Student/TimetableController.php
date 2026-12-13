<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Support\WeeklyTimetablePresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TimetableController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);
        $student = $request->user()->student;
        $enrollments = $student?->enrollments()
            ->get(['academic_year_id', 'school_class_id']) ?? collect();
        $academicYearIds = $enrollments->pluck('academic_year_id')->unique()->all();
        $availableSemesters = Semester::query()
            ->join('academic_years', 'academic_years.id', '=', 'semesters.academic_year_id')
            ->whereIn('semesters.academic_year_id', $academicYearIds)
            ->orderByDesc('academic_years.start_date')
            ->orderBy('semesters.number')
            ->select('semesters.*')
            ->with('academicYear:id,label')
            ->get();
        $selectedSemesterId = isset($validated['semester_id'])
            ? (int) $validated['semester_id']
            : null;
        $sessions = [];

        if ($selectedSemesterId !== null) {
            $selectedSemester = $availableSemesters->firstWhere('id', $selectedSemesterId);
            abort_if($selectedSemester === null, 404);

            $schoolClassIds = $enrollments
                ->where('academic_year_id', $selectedSemester->academic_year_id)
                ->pluck('school_class_id')
                ->unique()
                ->all();
            $sessions = WeeklyTimetablePresenter::present(
                WeeklyTimetablePresenter::orderedQuery()
                    ->where('semester_id', $selectedSemesterId)
                    ->whereIn('school_class_id', $schoolClassIds)
                    ->get(),
            );
        }

        return Inertia::render('Etudiant/Timetable/Index', [
            'semesters' => $availableSemesters->map(fn (Semester $semester): array => [
                'id' => $semester->id,
                'label' => $semester->academicYear->label.' — Semestre '.$semester->number,
            ])->all(),
            'selectedSemesterId' => $selectedSemesterId,
            'sessions' => $sessions,
        ]);
    }
}
