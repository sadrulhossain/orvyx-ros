<?php

namespace App\Support\Lists;

use App\Models\StockEntry;
use App\Support\ListQuery;
use App\Support\OrderOrGeneral;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The ledger, newest first. `?order=` shows the movements of that order's lots and what was issued to it from
 * other stock; `general` shows the movements of general lots.
 */
final class StockEntryList
{
    /** @return Builder<StockEntry> */
    public static function query(Request $request): Builder
    {
        $request->validate(['from' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'to' => ['sometimes', 'nullable', 'date_format:Y-m-d']]);

        $scope = OrderOrGeneral::scope($request);
        $query = ListQuery::apply(StockEntry::query()->with(['lot', 'location', 'material.unit', 'order']), $request, sortable: ['id', 'entry_date'], filters: [
            'type' => fn (Builder $q, string $value) => $q->where('type', $value),
            'material_id' => fn (Builder $q, string $value) => $q->where('material_id', (int) $value),
            'location_id' => fn (Builder $q, string $value) => $q->where('location_id', (int) $value),
            'from' => fn (Builder $q, string $value) => $q->where('entry_date', '>=', $value),
            'to' => fn (Builder $q, string $value) => $q->where('entry_date', '<=', $value),
        ], default: '-id');

        if ($scope === 'general') {
            $query->whereHas('lot', fn (Builder $l) => $l->whereNull('order_id'));
        } elseif ($scope !== null) {
            $query->where(fn (Builder $q) => $q->where('order_id', (int) $scope)->orWhereHas('lot', fn (Builder $l) => $l->where('order_id', (int) $scope)));
        }

        return $query;
    }
}
