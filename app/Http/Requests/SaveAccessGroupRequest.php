<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class SaveAccessGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super-administrateur')
            && $this->user()?->can('groups.manage');
    }

    public function rules(): array
    {
        $accessGroup = $this->route('accessGroup');
        $superAdministratorRoleId = Role::query()
            ->where('guard_name', 'web')
            ->where('name', 'super-administrateur')
            ->value('id');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('access_groups', 'name')->ignore($accessGroup),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'role_ids' => ['present', 'array'],
            'role_ids.*' => [
                'integer',
                Rule::exists('roles', 'id')->where('guard_name', 'web'),
                Rule::notIn(array_filter([$superAdministratorRoleId])),
            ],
        ];
    }
}
