<?php

namespace App\Http\Requests;

use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAdmissionApplicationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'school_class_id' => [
                'required',
                'integer',
                Rule::exists('classes', 'id')->where('is_published', true),
            ],
            'attachments' => ['sometimes', 'array', 'max:4'],
            'attachments.*.type' => ['required_with:attachments', Rule::in(['identity', 'diploma', 'transcript', 'other'])],
            'attachments.*.file' => [
                'required_with:attachments',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:10240',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('school_class_id')) {
                    return;
                }

                $schoolClass = SchoolClass::query()
                    ->with('formation:id,is_published')
                    ->find($this->integer('school_class_id'));

                if (! $schoolClass?->formation?->is_published) {
                    $validator->errors()->add(
                        'school_class_id',
                        'La formation choisie n’est pas publiée pour les préinscriptions.',
                    );
                }
            },
        ];
    }
}
