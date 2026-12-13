<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentEnrollment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->student()->first();

        $enrollments = $student
            ? $student->enrollments()
                ->with([
                    'academicYear:id,label',
                    'schoolClass:id,formation_id,level',
                    'schoolClass.formation:id,name',
                ])
                ->orderByDesc('enrolled_at')
                ->get()
                ->map(fn (StudentEnrollment $enrollment): array => [
                    'id' => $enrollment->id,
                    'academicYear' => $enrollment->academicYear->label,
                    'formation' => $enrollment->schoolClass->formation->name,
                    'level' => $enrollment->schoolClass->level,
                    'enrolledAt' => $enrollment->enrolled_at->format('d/m/Y'),
                ])
                ->all()
            : [];

        return Inertia::render('Dashboard/Etudiant', [
            'student' => $student ? [
                'name' => $user->name,
                'email' => $user->email,
                'studentNumber' => $student->student_number,
                'enrollments' => $enrollments,
            ] : null,
        ]);
    }
}
