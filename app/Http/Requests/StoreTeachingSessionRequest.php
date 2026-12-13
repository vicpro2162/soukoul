<?php

namespace App\Http\Requests;

use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTeachingSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('timetable.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'school_class_id' => ['required', 'integer', 'exists:classes,id'],
            'teaching_assignment_id' => ['required', 'integer', 'exists:teaching_assignments,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'session_type' => ['required', 'string', Rule::in(['cours', 'td', 'tp'])],
            'day_of_week' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5, 6])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $schoolClass = SchoolClass::query()->find($this->integer('school_class_id'));
                $teachingAssignment = TeachingAssignment::query()
                    ->with(['subject.teachingUnit', 'professor.roles', 'professor.groups.roles'])
                    ->find($this->integer('teaching_assignment_id'));

                if (
                    ! $schoolClass
                    || ! $teachingAssignment
                    || (int) $teachingAssignment->subject->teachingUnit->school_class_id !== $schoolClass->id
                ) {
                    $validator->errors()->add(
                        'teaching_assignment_id',
                        'Choisissez une matière affectée à la classe sélectionnée.',
                    );

                    return;
                }

                if (
                    ! $teachingAssignment->professor->is_active
                    || ! $teachingAssignment->professor->hasRole('professeur', 'web')
                ) {
                    $validator->errors()->add(
                        'teaching_assignment_id',
                        'La matière doit être affectée à un compte professeur actif.',
                    );
                }

                if (! $this->filled('room_id') && ! $schoolClass->default_room_id) {
                    $validator->errors()->add(
                        'room_id',
                        'Choisissez une salle; cette classe ne possède pas de salle par défaut.',
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'end_time.after' => 'L’heure de fin doit être postérieure à l’heure de début.',
            'day_of_week.in' => 'Les séances peuvent être planifiées du lundi au samedi.',
            'session_type.in' => 'Choisissez un type de séance valide.',
        ];
    }
}
