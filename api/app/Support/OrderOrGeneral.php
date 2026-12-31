<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * A purchasing or store entry names the order it is for, or says it is general stock (`general: true`).
 * A blank is refused, so general stock is always a choice and never an omission. It is stored as no order.
 */
final class OrderOrGeneral
{
    /**
     * @param  bool  $creating  a new record must choose; a change is checked only when it sends either field
     * @return array<string, list<mixed>>
     */
    public static function rules(Request $request, bool $creating = true): array
    {
        $general = $request->boolean('general');
        $required = ! $general && ($creating || $request->has('order_id') || $request->has('general'));

        return [
            'general' => ['sometimes', 'boolean'],
            'order_id' => [Rule::requiredIf($required), Rule::prohibitedIf($general), 'nullable', 'integer', 'exists:orders,id'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data  validated input
     * @return array<string, mixed>
     */
    public static function apply(array $data): array
    {
        if (filter_var($data['general'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $data['order_id'] = null;
        }

        unset($data['general']);

        return $data;
    }
}
