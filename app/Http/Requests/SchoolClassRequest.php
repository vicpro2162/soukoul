<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schoolClass = $this->route('schoolClass');

        return [
            'formation_id' => ['required', 'integer', 'exists:formations,id'],
            'default_room_id' => ['required', 'integer', 'exists:rooms,id'],
            'level' => [
                'required',
                'string',
                'max:100',
                Rule::unique('classes', 'level')
                    ->where(fn ($query) => $query->where('formation_id', $this->input('formation_id')))
                    ->ignore($schoolClass?->id),
            ],
            'is_published' => ['present', 'boolean'],
        ];
    }
}
