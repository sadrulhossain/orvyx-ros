<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Department::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = StoreDepartmentRequest::fields($this->route('department')?->id);
        $rules['name'] = ['sometimes', ...$rules['name']];

        return $rules;
    }
}
