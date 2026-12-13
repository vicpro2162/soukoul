<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AcademicYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $academicYear = $this->route('academicYear');

        return [
            'label' => [
                'required',
                'string',
                'max:20',
                Rule::unique('academic_years', 'label')->ignore($academicYear?->id),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $academicYear = $this->route('academicYear');

                if (! $academicYear || $validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach ($academicYear->semesters as $semester) {
                    if (
                        CarbonImmutable::parse($this->input('start_date'))->gt($semester->start_date)
                        || CarbonImmutable::parse($this->input('end_date'))->lt($semester->end_date)
                    ) {
                        $validator->errors()->add(
                            'start_date',
                            'Les dates de l’année doivent inclure celles de ses semestres.',
                        );

                        return;
                    }
                }
            },
        ];
    }
}
