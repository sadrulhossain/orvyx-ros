<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Style;
use App\Rules\UniqueInsensitive;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStyleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Style::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return self::fields();
    }

    /** @return array<string, list<mixed>> */
    public static function fields(?int $ignore = null): array
    {
        return [
            'code' => ['required', 'string', 'max:40', new UniqueInsensitive('styles', 'code', $ignore)],
            'name' => ['required', 'string', 'max:160'],
            'buyer_id' => ['nullable', 'integer', 'exists:buyers,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'active' => ['sometimes', 'boolean'],
            'garment_type' => ['nullable', Rule::in(array_keys((array) config('process_templates.defaults')))],
            'label_main' => ['nullable', 'string', 'max:100'],
            'label_size' => ['nullable', 'string', 'max:100'],
            'label_care' => ['nullable', 'string', 'max:100'],
            // Fibre content of the fabric, adding up to 100 percent.
            'fabric_composition' => ['nullable', 'array', 'max:10', self::wholeComposition(...)],
            'fabric_composition.*.fibre' => ['required', 'string', 'max:40'],
            'fabric_composition.*.percent' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
            'fabric_quality' => ['nullable', 'string', 'max:100'],
            'fabric_certification_id' => ['nullable', 'integer', 'exists:certifications,id'],
            'preferred_supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'buttons_front' => ['nullable', 'integer', 'between:0,100'],
            'buttons_cuff' => ['nullable', 'integer', 'between:0,100'],
            'pocket_count' => ['nullable', 'integer', 'between:0,100'],
            'wash_instruction' => ['nullable', 'string', 'max:500'],
        ];
    }

    public static function wholeComposition(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_array($value) && $value !== [] && abs(array_sum(array_column($value, 'percent')) - 100) > 0.001) {
            $fail('The fibre shares must add up to 100 percent.');
        }
    }
}
