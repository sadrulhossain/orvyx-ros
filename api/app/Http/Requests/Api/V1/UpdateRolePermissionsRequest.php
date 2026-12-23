<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRolePermissionsRequest extends FormRequest
{
    /** The route checks `permissions.update`; here the role itself must be one the API may change. */
    public function authorize(): bool
    {
        $role = $this->route('role');

        return $role?->guard_name === 'api' && $role->name !== config('access.superadmin_role');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...GrantablePermissions::rules($this->user()),
            'permissions' => ['present', 'array'],
        ];
    }
}
