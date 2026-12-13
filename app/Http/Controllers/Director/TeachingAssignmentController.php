<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeachingAssignmentRequest;
use App\Models\TeachingAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        DB::transaction(function () use ($request, $teachingAssignment): void {
            $lockedAssignment = TeachingAssignment::query()
                ->lockForUpdate()
                ->findOrFail($teachingAssignment->getKey());

            if ($lockedAssignment->teachingSessions()->exists()) {
                throw ValidationException::withMessages([
                    'catalog' => 'Supprimez ou replanifiez d’abord les séances liées à cette affectation.',
                ]);
            }

            $lockedAssignment->update($request->validated());
        });

        return to_route('academic-structure.index')->with('success', 'Affectation pédagogique mise à jour.');
    }

    public function destroy(TeachingAssignment $teachingAssignment): RedirectResponse
    {
        DB::transaction(function () use ($teachingAssignment): void {
            $lockedAssignment = TeachingAssignment::query()
                ->lockForUpdate()
                ->findOrFail($teachingAssignment->getKey());

            if ($lockedAssignment->teachingSessions()->exists()) {
                throw ValidationException::withMessages([
                    'catalog' => 'Supprimez ou replanifiez d’abord les séances liées à cette affectation.',
                ]);
            }

            $lockedAssignment->delete();
        });

        return to_route('academic-structure.index')->with('success', 'Affectation pédagogique supprimée.');
    }
}
