<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Order;
use App\Models\Style;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Order::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...self::fields(),
            'delivery_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:order_date'],
            // Left out: the style's buyer.
            'buyer_id' => ['required', 'integer', 'exists:buyers,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('buyer_id') && $this->filled('style_id')) {
            $this->merge(['buyer_id' => Style::query()->whereKey($this->integer('style_id'))->value('buyer_id')]);
        }
    }

    /** @return array<string, list<mixed>> */
    public static function fields(?int $ignore = null): array
    {
        return [
            'number' => ['required', 'string', 'max:40', new UniqueInsensitive('orders', 'number', $ignore)],
            'buyer_id' => ['required', 'integer', 'exists:buyers,id'],
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'buyer_po' => ['nullable', 'string', 'max:80'],
            'order_date' => ['required', 'date_format:Y-m-d'],
            'delivery_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:order_date'],
            'currency' => ['sometimes', 'string', Rule::in(array_keys((array) config('orders.currencies')))],
            'exchange_rate' => ['sometimes', 'numeric', 'gt:0', 'lt:1000000', 'decimal:0,6'],
            'notes' => ['nullable', 'string', 'max:500'],
            'certification_ids' => ['sometimes', 'array', 'max:20'],
            'certification_ids.*' => ['integer', 'distinct', 'exists:certifications,id'],
        ];
    }
}
