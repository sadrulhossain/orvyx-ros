<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Ordered against cut, packed and dispatched pieces, per colour and size, in whole pieces.
 *
 * Cut is the bundles made from cut lays, packed is the carton lines, dispatched is the carton lines on a packing list
 * that has left in a dispatch. Buyer returns are recorded for the dispatch, not per colour and size, so they are only totalled.
 * A short figure is ordered less the stage's count, so a negative one means more than was ordered.
 */
final class OrderReconciliation
{
    /**
     * @return array{lines: list<array<string, mixed>>, totals: array<string, int>}
     */
    public static function forOrder(Order $order): array
    {
        $rows = DB::select(<<<'SQL'
            select k.colour_id, k.size_id, c.name as colour, s.name as size,
                   coalesce(o.quantity, 0) as ordered, coalesce(b.quantity, 0) as cut,
                   coalesce(p.packed, 0) as packed, coalesce(p.dispatched, 0) as dispatched
            from (
                select colour_id, size_id from order_lines where order_id = :o1
                union select colour_id, size_id from bundles where order_id = :o2
                union select cl.colour_id, cl.size_id from carton_lines cl join cartons ct on ct.id = cl.carton_id where ct.order_id = :o3
            ) k
            join colours c on c.id = k.colour_id
            join sizes s on s.id = k.size_id
            left join order_lines o on o.order_id = :o4 and o.colour_id = k.colour_id and o.size_id = k.size_id
            left join (select colour_id, size_id, sum(quantity) as quantity from bundles where order_id = :o5 group by colour_id, size_id) b
                on b.colour_id = k.colour_id and b.size_id = k.size_id
            left join (
                select cl.colour_id, cl.size_id, sum(cl.quantity) as packed,
                       sum(case when d.id is not null then cl.quantity else 0 end) as dispatched
                from carton_lines cl
                join cartons ct on ct.id = cl.carton_id
                left join deliveries_out d on d.packing_list_id = ct.packing_list_id
                where ct.order_id = :o6
                group by cl.colour_id, cl.size_id
            ) p on p.colour_id = k.colour_id and p.size_id = k.size_id
            order by c.name, s.sort, s.name
            SQL, ['o1' => $order->id, 'o2' => $order->id, 'o3' => $order->id, 'o4' => $order->id, 'o5' => $order->id, 'o6' => $order->id]);

        $totals = ['ordered' => 0, 'cut' => 0, 'packed' => 0, 'dispatched' => 0];
        $lines = [];

        foreach ($rows as $row) {
            $figures = ['ordered' => (int) $row->ordered, 'cut' => (int) $row->cut, 'packed' => (int) $row->packed, 'dispatched' => (int) $row->dispatched];

            foreach ($figures as $key => $value) {
                $totals[$key] += $value;
            }

            $lines[] = ['colour_id' => (int) $row->colour_id, 'size_id' => (int) $row->size_id, 'colour' => $row->colour, 'size' => $row->size, ...$figures, ...self::gaps($figures)];
        }

        $totals = [...$totals, ...self::gaps($totals)];
        $totals['returned'] = (int) DB::table('buyer_returns as r')->join('deliveries_out as d', 'd.id', '=', 'r.delivery_out_id')
            ->join('packing_lists as l', 'l.id', '=', 'd.packing_list_id')->where('l.order_id', $order->id)->sum('r.quantity');

        return ['lines' => $lines, 'totals' => $totals];
    }

    /**
     * @param  array{ordered: int, cut: int, packed: int, dispatched: int}  $f
     * @return array{short_cut: int, short_packed: int, short_dispatched: int}
     */
    private static function gaps(array $f): array
    {
        return ['short_cut' => $f['ordered'] - $f['cut'], 'short_packed' => $f['ordered'] - $f['packed'], 'short_dispatched' => $f['ordered'] - $f['dispatched']];
    }
}
