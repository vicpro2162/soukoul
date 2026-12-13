<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $formation = $this->route('formation');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('formations', 'name')->ignore($formation?->id),
            ],
            'is_published' => ['present', 'boolean'],
        ];
    }
}
