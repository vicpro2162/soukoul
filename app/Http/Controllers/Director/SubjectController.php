<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubjectRequest;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class SubjectController extends Controller
{
    public function store(SubjectRequest $request): RedirectResponse
    {
        Subject::create($request->validated());

        return to_route('academic-structure.index')->with('success', 'Matière créée.');
    }

    public function update(SubjectRequest $request, Subject $subject): RedirectResponse
    {
        $subject->update($request->validated());

        return to_route('academic-structure.index')->with('success', 'Matière mise à jour.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        if ($subject->teachingAssignment()->exists()) {
            throw ValidationException::withMessages([
                'catalog' => 'Retirez d’abord le professeur affecté à cette matière.',
            ]);
        }

        $subject->delete();

        return to_route('academic-structure.index')->with('success', 'Matière supprimée.');
    }
}
