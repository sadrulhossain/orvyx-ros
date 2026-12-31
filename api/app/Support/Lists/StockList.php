<?php

namespace App\Support\Lists;

use App\Models\Material;
use App\Support\ListQuery;
use App\Support\OrderOrGeneral;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stock per material, summed from the ledger; each lot is valued at its own unit price. `?order=` narrows the
 * balance to the lots of one order or of general stock. The reorder warning is always about all the stock.
 */
final class StockList
{
    /** @return Builder<Material> */
    public static function query(Request $request): Builder
    {
        $scope = OrderOrGeneral::scope($request);
        $low = '(materials.reorder_level is not null and coalesce((select sum(s.quantity) from stock_entries s where s.material_id = materials.id), 0) < materials.reorder_level)';

        $totals = DB::table('stock_entries as e')
            ->join('lots as l', 'l.id', '=', 'e.lot_id')
            ->groupBy('e.material_id')
            ->selectRaw('e.material_id, sum(e.quantity) as balance, round(sum(e.quantity * l.unit_price), -2)::bigint as value');

        if ($scope !== null) {
            OrderOrGeneral::constrain($totals, 'l.order_id', $scope);
        }

        $query = Material::query()
            ->with(['category', 'unit'])
            ->leftJoinSub($totals, 't', 't.material_id', '=', 'materials.id')
            ->select('materials.*')
            ->selectRaw('coalesce(t.balance, 0)::numeric(20, 4) as balance, coalesce(t.value, 0) as value')
            ->selectRaw("{$low} as low");

        // Only materials that order (or general stock) has ever held.
        if ($scope !== null) {
            $query->whereNotNull('t.material_id');
        }

        return ListQuery::apply($query, $request, search: ['code', 'name'], sortable: ['code', 'name'], filters: [
            'division' => fn (Builder $q, string $value) => $q->whereHas('category', fn (Builder $c) => $c->where('division', $value)),
            'level' => fn (Builder $q, string $value) => match ($value) {
                'low' => $q->whereRaw($low),
                'in_stock' => $q->whereRaw('coalesce(t.balance, 0) <> 0'),
                default => $q,
            },
        ], default: 'code');
    }
}
