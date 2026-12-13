<?php

namespace App\Http\Controllers\Professor;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Support\WeeklyTimetablePresenter;
use Illuminate\Database\Eloquent\Builder;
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
        $professorId = $request->user()->id;
        $availableSemesters = Semester::query()
            ->join('academic_years', 'academic_years.id', '=', 'semesters.academic_year_id')
            ->whereHas(
                'teachingSessions.teachingAssignment',
                fn (Builder $assignments): Builder => $assignments->where('professor_id', $professorId),
            )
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
            abort_unless($availableSemesters->contains('id', $selectedSemesterId), 404);

            $sessions = WeeklyTimetablePresenter::present(
                WeeklyTimetablePresenter::orderedQuery()
                    ->where('semester_id', $selectedSemesterId)
                    ->whereHas(
                        'teachingAssignment',
                        fn (Builder $assignments): Builder => $assignments->where('professor_id', $professorId),
                    )
                    ->get(),
            );
        }

        return Inertia::render('Professeur/Timetable/Index', [
            'semesters' => $availableSemesters->map(fn (Semester $semester): array => [
                'id' => $semester->id,
                'label' => $semester->academicYear->label.' — Semestre '.$semester->number,
            ])->all(),
            'selectedSemesterId' => $selectedSemesterId,
            'sessions' => $sessions,
        ]);
    }
}
