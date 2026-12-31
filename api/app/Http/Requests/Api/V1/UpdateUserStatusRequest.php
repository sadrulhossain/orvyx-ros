<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UserState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('suspend', $this->route('user')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::in([UserState::Active->value, UserState::Suspended->value])]];
    }
}
