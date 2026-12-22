<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/** The personal details of a user: the same fields are edited by an administrator and by the user. */
class UserProfile
{
    /** Attribute names saved from a request. */
    public const FIELDS = ['phone', 'employee_code', 'designation', 'department', 'address'];

    /**
     * @return array<string, mixed>
     */
    public static function rules(mixed $ignoreUser = null): array
    {
        return [
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'employee_code' => ['sometimes', 'nullable', 'string', 'max:40', Rule::unique('users', 'employee_code')->ignore($ignoreUser)],
            'designation' => ['sometimes', 'nullable', 'string', 'max:120'],
            'department' => ['sometimes', 'nullable', 'string', 'max:120'],
            'address' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
