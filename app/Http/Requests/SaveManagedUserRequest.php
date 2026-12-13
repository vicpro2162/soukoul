<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveManagedUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super-administrateur')
            && $this->user()?->can('users.manage');
    }

    public function rules(): array
    {
        $managedUser = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($managedUser),
            ],
            'role_ids' => ['present', 'array'],
            'role_ids.*' => [
                'integer',
                Rule::exists('roles', 'id')->where('guard_name', 'web'),
            ],
            'group_ids' => ['present', 'array'],
            'group_ids.*' => ['integer', Rule::exists('access_groups', 'id')],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                if (empty($this->input('role_ids')) && empty($this->input('group_ids'))) {
                    $validator->errors()->add('role_ids', 'Attribuez au moins un rôle direct ou un groupe.');
                }
            },
        ];
    }
}
