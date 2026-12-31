<?php

namespace App\Support;

use App\Enums\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * Stock reports, all summed from the ledger. Quantities come back as exact decimal strings, money in stored units (App\Support\Money).
 * A `$scope` narrows a report to the lots of one order or of general stock (OrderOrGeneral::scope); null is all stock.
 */
final class Reports
{
    /**
     * Per material: stock at the start of the period, what came in, what went out and what was left.
     * Transfers move goods between locations only, so they are neither.
     *
     * @return list<array<string, string>>
     */
    public static function movement(string $from, string $to, ?string $scope = null): array
    {
        $stockMovementTransfer = StockMovement::Transfer->value;

        return self::rows(<<<SQL
            select m.code, m.name as material, u.code as unit,
                   coalesce(sum(e.quantity) filter (where e.entry_date < ?::date), 0)::numeric(20, 4) as opening,
                   coalesce(sum(e.quantity) filter (where e.entry_date >= ?::date and e.type <> '{$stockMovementTransfer}' and e.quantity > 0), 0)::numeric(20, 4) as received,
                   coalesce(-sum(e.quantity) filter (where e.entry_date >= ?::date and e.type <> '{$stockMovementTransfer}' and e.quantity < 0), 0)::numeric(20, 4) as issued,
                   sum(e.quantity)::numeric(20, 4) as closing
            from stock_entries e
            join materials m on m.id = e.material_id
            join units u on u.id = m.unit_id
            join lots l on l.id = e.lot_id
            where e.entry_date <= ?::date and (not ?::boolean or l.order_id is not distinct from ?::bigint)
            group by m.id, u.code
            order by m.code
            SQL, [$from, $from, $from, $to, ...self::scoped($scope)]);
    }

    /**
     * Per material: what is in stock by how long ago its lot was received.
     *
     * @return list<array<string, string>>
     */
    public static function stockAge(string $today, ?string $scope = null): array
    {
        return self::rows(<<<'SQL'
            select m.code, m.name as material, u.code as unit,
                   coalesce(sum(e.quantity) filter (where ?::date - l.received_date <= 30), 0)::numeric(20, 4) as days_30,
                   coalesce(sum(e.quantity) filter (where ?::date - l.received_date between 31 and 90), 0)::numeric(20, 4) as days_90,
                   coalesce(sum(e.quantity) filter (where ?::date - l.received_date between 91 and 180), 0)::numeric(20, 4) as days_180,
                   coalesce(sum(e.quantity) filter (where ?::date - l.received_date > 180), 0)::numeric(20, 4) as older,
                   sum(e.quantity)::numeric(20, 4) as total
            from stock_entries e
            join lots l on l.id = e.lot_id
            join materials m on m.id = e.material_id
            join units u on u.id = m.unit_id
            where (not ?::boolean or l.order_id is not distinct from ?::bigint)
            group by m.id, u.code
            having sum(e.quantity) <> 0
            order by m.code
            SQL, [$today, $today, $today, $today, ...self::scoped($scope)]);
    }

    /**
     * Value of stock by store division and owner, each lot at its own unit price.
     *
     * @return list<array<string, string>>
     */
    public static function valuation(?string $scope = null): array
    {
        return self::rows(<<<'SQL'
            select c.division, e.ownership, round(sum(e.quantity * l.unit_price), -2)::bigint as value
            from stock_entries e
            join lots l on l.id = e.lot_id
            join materials m on m.id = e.material_id
            join material_categories c on c.id = m.material_category_id
            where (not ?::boolean or l.order_id is not distinct from ?::bigint)
            group by c.division, e.ownership
            having sum(e.quantity) <> 0
            order by c.division, e.ownership
            SQL, self::scoped($scope));
    }

    /** @return array{string, int|null} whether to narrow, and to which order */
    private static function scoped(?string $scope): array
    {
        return [$scope === null ? 'false' : 'true', $scope === null ? null : OrderOrGeneral::orderId($scope)];
    }

    /**
     * @param  list<string|int|null>  $bindings
     * @return list<array<string, string>>
     */
    private static function rows(string $sql, array $bindings = []): array
    {
        return array_values(array_map(
            fn (object $row) => array_map(fn (mixed $value) => (string) $value, (array) $row),
            DB::select($sql, $bindings),
        ));
    }
}
