<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;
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

    /** `?order=<id>|general` on a stock screen or export. Null when it is not sent: all stock. */
    public static function scope(Request $request): ?string
    {
        $scope = $request->validate(['order' => ['sometimes', 'nullable', 'regex:/^(general|\d{1,18})$/']])['order'] ?? null;

        return $scope === null || $scope === '' ? null : (string) $scope;
    }

    /** The order id of a scope; null is general stock. */
    public static function orderId(string $scope): ?int
    {
        return $scope === 'general' ? null : (int) $scope;
    }

    /** Narrows a query to a scope: `where col is null` for general stock. */
    public static function constrain(Builder $query, string $column, string $scope): void
    {
        $query->where($column, self::orderId($scope));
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
