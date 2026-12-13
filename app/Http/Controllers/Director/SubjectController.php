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
        $validated = $request->validated();

        if (
            (int) $validated['teaching_unit_id'] !== (int) $subject->teaching_unit_id
            && $subject->teachingAssignment()->whereHas('teachingSessions')->exists()
        ) {
            throw ValidationException::withMessages([
                'catalog' => 'Une matière avec des séances planifiées ne peut pas être déplacée vers une autre unité d’enseignement.',
            ]);
        }

        $subject->update($validated);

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
