<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'teaching_unit_id' => ['required', 'integer', 'exists:teaching_units,id'],
            'name' => ['required', 'string', 'max:255'],
            'coefficient' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99.99'],
        ];
    }
}
