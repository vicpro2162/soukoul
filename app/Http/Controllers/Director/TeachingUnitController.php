<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeachingUnitRequest;
use App\Models\TeachingUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class TeachingUnitController extends Controller
{
    public function store(TeachingUnitRequest $request): RedirectResponse
    {
        TeachingUnit::create($request->validated());

        return to_route('academic-structure.index')->with('success', 'Unité d’enseignement créée.');
    }

    public function update(TeachingUnitRequest $request, TeachingUnit $teachingUnit): RedirectResponse
    {
        $teachingUnit->update($request->validated());

        return to_route('academic-structure.index')->with('success', 'Unité d’enseignement mise à jour.');
    }

    public function destroy(TeachingUnit $teachingUnit): RedirectResponse
    {
        if ($teachingUnit->subjects()->exists()) {
            throw ValidationException::withMessages([
                'catalog' => 'Supprimez d’abord les matières de cette unité d’enseignement.',
            ]);
        }

        $teachingUnit->delete();

        return to_route('academic-structure.index')->with('success', 'Unité d’enseignement supprimée.');
    }
}
