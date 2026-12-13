<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicYearRequest;
use App\Http\Requests\FormationRequest;
use App\Http\Requests\SchoolClassRequest;
use App\Http\Requests\SemesterRequest;
use App\Models\AcademicYear;
use App\Models\Formation;
use App\Models\SchoolClass;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AcademicStructureController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard/StructurePedagogique', [
            'academicYears' => AcademicYear::with('semesters')->orderByDesc('start_date')->get(),
            'formations' => Formation::with('classes')->orderBy('name')->get(),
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
        $semester->delete();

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
        SchoolClass::create($request->validated());

        return to_route('academic-structure.index')->with('success', 'Classe créée.');
    }

    public function updateSchoolClass(SchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update($request->validated());

        return to_route('academic-structure.index')->with('success', 'Classe mise à jour.');
    }

    public function destroySchoolClass(SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->delete();

        return to_route('academic-structure.index')->with('success', 'Classe supprimée.');
    }
}
