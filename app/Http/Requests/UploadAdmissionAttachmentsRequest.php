<?php

namespace App\Http\Requests;

use App\Models\AdmissionApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadAdmissionAttachmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $application = AdmissionApplication::query()
            ->trackable()
            ->find(session('admissions.application_id'));

        return $application?->status === AdmissionApplication::STATUS_NEEDS_INFORMATION
            && hash_equals(
                (string) $application->tracking_code_hash,
                (string) session('admissions.tracking_code_hash'),
            );
    }

    public function rules(): array
    {
        return [
            'attachments' => ['required', 'array', 'min:1', 'max:4'],
            'attachments.*.type' => ['required', Rule::in(['identity', 'diploma', 'transcript', 'other'])],
            'attachments.*.file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:10240',
            ],
        ];
    }
}
