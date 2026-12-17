<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class SavePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order_plans.update') ?? false;
    }

    /**
     * Key dates run in order and end by the delivery date.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $order = $this->route('order');
        $by = $order instanceof Order && $order->delivery_date !== null ? ['before_or_equal:'.$order->delivery_date->toDateString()] : [];

        return [
            'batch_size' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'material_need_by' => ['required', 'date_format:Y-m-d', ...$by],
            'cutting_start' => ['required', 'date_format:Y-m-d', 'after_or_equal:material_need_by', ...$by],
            'sewing_start' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:cutting_start', ...$by],
            'finishing_start' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:cutting_start', ...($this->filled('sewing_start') ? ['after_or_equal:sewing_start'] : []), ...$by],
        ];
    }
}
