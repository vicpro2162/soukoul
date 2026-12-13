<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $semester = $this->route('semester');

        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'number' => [
                'required',
                'integer',
                Rule::in([1, 2]),
                Rule::unique('semesters', 'number')
                    ->where(fn ($query) => $query->where('academic_year_id', $this->input('academic_year_id')))
                    ->ignore($semester?->id),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $academicYear = AcademicYear::find($this->input('academic_year_id'));

                if (! $academicYear) {
                    return;
                }

                if (
                    CarbonImmutable::parse($this->input('start_date'))->lt($academicYear->start_date)
                    || CarbonImmutable::parse($this->input('end_date'))->gt($academicYear->end_date)
                ) {
                    $validator->errors()->add(
                        'start_date',
                        'Les dates du semestre doivent être comprises dans l’année académique.',
                    );
                }
            },
        ];
    }
}
