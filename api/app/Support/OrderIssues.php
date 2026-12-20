<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Material the store has issued to an order, net of returns: what the floor holds. */
class OrderIssues
{
    /** Rows of order_id, material_id and total (decimal), one per order and material. */
    public static function totals(): Builder
    {
        return DB::table('issue_lines as il')
            ->join('issues as i', 'i.id', '=', 'il.issue_id')
            ->join('lots as l', 'l.id', '=', 'il.lot_id')
            ->whereNotNull('i.order_id')
            ->groupBy('i.order_id', 'l.material_id')
            ->selectRaw('i.order_id, l.material_id, sum(il.quantity) - coalesce(sum((select sum(sr.quantity) from store_returns sr where sr.issue_line_id = il.id)), 0) as total');
    }

    /** The same as an SQL fragment for raw queries. */
    public static function sql(): string
    {
        return self::totals()->toSql();
    }
}
