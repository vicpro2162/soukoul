<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudentEnrollmentRequest;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentEnrollmentController extends Controller
{
    public function store(StudentEnrollmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $student = Student::query()
                ->lockForUpdate()
                ->findOrFail($validated['student_id']);

            if ($student->enrollments()->where('academic_year_id', $validated['academic_year_id'])->exists()) {
                throw ValidationException::withMessages([
                    'student_id' => 'Cet étudiant est déjà inscrit pour cette année académique.',
                ]);
            }

            StudentEnrollment::create([
                ...$validated,
                'enrolled_at' => now(),
            ]);
        });

        return to_route('academic-structure.index')->with('success', 'Inscription annuelle enregistrée.');
    }
}
