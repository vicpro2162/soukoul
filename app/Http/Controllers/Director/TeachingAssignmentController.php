<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeachingAssignmentRequest;
use App\Models\TeachingAssignment;
use Illuminate\Http\RedirectResponse;

class TeachingAssignmentController extends Controller
{
    public function store(TeachingAssignmentRequest $request): RedirectResponse
    {
        TeachingAssignment::create($request->validated());

        return to_route('academic-structure.index')->with('success', 'Professeur affecté à la matière.');
    }

    public function update(
        TeachingAssignmentRequest $request,
        TeachingAssignment $teachingAssignment,
    ): RedirectResponse {
        $teachingAssignment->update($request->validated());

        return to_route('academic-structure.index')->with('success', 'Affectation pédagogique mise à jour.');
    }

    public function destroy(TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $teachingAssignment->delete();

        return to_route('academic-structure.index')->with('success', 'Affectation pédagogique supprimée.');
    }
}
