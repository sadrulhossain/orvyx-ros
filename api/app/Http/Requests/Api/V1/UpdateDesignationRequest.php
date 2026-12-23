<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Designation;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDesignationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Designation::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = StoreDesignationRequest::fields($this->route('designation')?->id);
        $rules['name'] = ['sometimes', ...$rules['name']];

        return $rules;
    }
}
