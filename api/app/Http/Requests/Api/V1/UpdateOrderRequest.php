<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\OrderStatus;
use App\Models\Order;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Order::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $order = $this->route('order');
        $rules = StoreOrderRequest::fields($order instanceof Order ? $order->id : null);

        // The delivery date is checked against the stored order date when only the delivery date is sent.
        if (! $this->has('order_date') && $order instanceof Order) {
            $rules['delivery_date'] = ['required', 'date_format:Y-m-d', 'after_or_equal:'.$order->order_date->toDateString()];
        }

        return array_map(fn (array $r) => ['sometimes', ...$r], $rules);
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $order = $this->route('order');

            if (! $order instanceof Order) {
                return;
            }

            if (! $order->isLocked() && $order->unit_price !== null && (($this->has('currency') && $this->input('currency') !== $order->currency)
                || (is_numeric($this->input('exchange_rate')) && ! BigDecimal::of((string) $this->input('exchange_rate'))->isEqualTo((string) $order->exchange_rate)))) {
                $validator->errors()->add('currency', 'The currency and rate are fixed by the quotation.');
            }

            if ($order->isLocked()) {
                $validator->errors()->add('status', "A {$order->status} order cannot be changed.");
            } elseif ($order->status !== OrderStatus::Draft->value && $this->has('style_id') && $this->integer('style_id') !== $order->style_id) {
                $validator->errors()->add('style_id', 'The style can be changed only while the order is a draft.');
            } elseif (! $order->isEditable() && $this->has('certification_ids')) {
                $current = $order->certifications()->pluck('certifications.id')->sort()->values()->all();

                if ($current !== collect((array) $this->input('certification_ids'))->map(intval(...))->sort()->values()->all()) {
                    $validator->errors()->add('certification_ids', 'Certification needs are fixed once the order is planned.');
                }
            }
        }];
    }
}
