<?php

namespace App\Http\Requests\Api\V1;

use App\Support\UserProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Changing the password, the email or the store PIN needs the current password.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user())],
            ...UserProfile::rules($this->user()),
            'current_password' => ['required_with:password,pin,email', 'string', 'current_password:api'],
            'pin' => ['sometimes', 'string', 'regex:/^\d{4,6}$/'],
            'password' => ['sometimes', 'string', 'min:12', 'max:255', 'confirmed', 'different:current_password'],
        ];
    }
}
