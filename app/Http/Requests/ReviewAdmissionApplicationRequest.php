<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewAdmissionApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('secretariat') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    'under_review',
                    'needs_information',
                    'accepted',
                    'rejected',
                ]),
            ],
            'public_message' => [
                'nullable',
                'string',
                'max:2000',
                Rule::requiredIf($this->input('status') === 'needs_information'),
            ],
        ];
    }
}
