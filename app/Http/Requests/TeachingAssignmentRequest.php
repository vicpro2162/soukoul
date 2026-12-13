<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TeachingAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $teachingAssignment = $this->route('teachingAssignment');

        return [
            'subject_id' => [
                'required',
                'integer',
                'exists:subjects,id',
                Rule::unique('teaching_assignments', 'subject_id')->ignore($teachingAssignment?->id),
            ],
            'professor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['professor_id', 'subject_id'])) {
                    return;
                }

                $professor = User::query()
                    ->with(['roles', 'groups.roles'])
                    ->find($this->integer('professor_id'));

                if (! $professor || ! $professor->hasRole('professeur', 'web')) {
                    $validator->errors()->add(
                        'professor_id',
                        'Choisissez un compte actif disposant du rôle professeur.',
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'subject_id.unique' => 'Cette matière a déjà un professeur affecté.',
            'professor_id.exists' => 'Choisissez un compte professeur actif.',
        ];
    }
}
