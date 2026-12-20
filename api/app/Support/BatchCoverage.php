<?php

namespace App\Support;

use App\Models\Batch;
use App\Models\Order;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;

/**
 * Whether the stock held covers each batch of a planned order, in exact decimals.
 *
 * A batch's need of a material is its share of the planned requirement: each bill of materials line (kept with the plan)
 * is spread over the batches it applies to (those of its colour, or all) by pieces, the last batch taking the rounding remainder.
 * What an issue to the batch has already drawn (net of returns) comes off the need. The stock free for the order
 * (on hand less what other orders hold) is then given to the batches in number order, so the first batches are covered first.
 */
final class BatchCoverage
{
    private const SCALE = 4;

    /**
     * @return array{batches: list<array<string, mixed>>, materials: list<array<string, mixed>>}
     */
    public static function forOrder(Order $order): array
    {
        $plan = $order->plan()->first();
        $batches = $order->batches()->with('colour')->orderBy('number')->get();

        if ($plan === null || $batches->isEmpty()) {
            return ['batches' => [], 'materials' => []];
        }

        $materials = DB::table('plan_materials as p')->join('materials as m', 'm.id', '=', 'p.material_id')->join('units as u', 'u.id', '=', 'm.unit_id')
            ->where('p.order_plan_id', $plan->id)->orderBy('m.code')->get(['p.material_id', 'p.inputs', 'm.code', 'm.name', 'u.code as unit']);

        $drawn = self::drawn($order->id);
        $lead = DB::table('supplier_materials as sm')->join('suppliers as s', 's.id', '=', 'sm.supplier_id')->whereNotNull('s.lead_time_days')
            ->groupBy('sm.material_id')->selectRaw('sm.material_id, min(s.lead_time_days) as days')->pluck('days', 'material_id');
        $perDay = $order->production_days !== null && $order->production_days > 0 ? $order->production_days : null;

        $pool = [];
        $short = [];
        $rows = $batches->map(fn ($b) => ['id' => $b->id, 'number' => $b->number, 'colour' => $b->colour?->name, 'quantity' => (int) $b->quantity, 'materials' => []])->all();
        $summary = [];

        foreach ($materials as $material) {
            $needs = self::needs($batches->all(), json_decode((string) $material->inputs, true) ?: []);
            $free = BigDecimal::of(Reservations::onHand((int) $material->material_id))->minus(Reservations::heldForOthers((int) $material->material_id, $order->id));
            $pool[$material->material_id] = $free->isNegative() ? BigDecimal::zero() : $free;
            $totalRemaining = BigDecimal::zero();

            foreach ($rows as $i => $row) {
                $need = $needs[$row['id']] ?? BigDecimal::zero();
                $issued = BigDecimal::of($drawn[$row['id']][$material->material_id] ?? '0');
                $remaining = $need->minus($issued);
                $remaining = $remaining->isNegative() ? BigDecimal::zero() : $remaining;
                $covered = $pool[$material->material_id]->isLessThan($remaining) ? $pool[$material->material_id] : $remaining;
                $pool[$material->material_id] = $pool[$material->material_id]->minus($covered);
                $totalRemaining = $totalRemaining->plus($remaining);

                if ($need->isZero()) {
                    continue;
                }

                $rows[$i]['materials'][] = [
                    'material_id' => (int) $material->material_id, 'code' => $material->code, 'name' => $material->name, 'unit' => $material->unit,
                    'need' => (string) $need->toScale(self::SCALE), 'issued' => (string) $issued->toScale(self::SCALE),
                    'remaining' => (string) $remaining->toScale(self::SCALE), 'covered' => (string) $covered->toScale(self::SCALE),
                    'shortfall' => (string) $remaining->minus($covered)->toScale(self::SCALE),
                ];
            }

            $onHand = BigDecimal::of(Reservations::onHand((int) $material->material_id))->minus(Reservations::heldForOthers((int) $material->material_id, $order->id));
            $onHand = $onHand->isNegative() ? BigDecimal::zero() : $onHand;
            $needBy = $plan->material_need_by;
            $days = $lead[$material->material_id] ?? null;
            $summary[] = [
                'material_id' => (int) $material->material_id, 'code' => $material->code, 'unit' => $material->unit,
                'free_stock' => (string) $onHand->toScale(self::SCALE), 'remaining' => (string) $totalRemaining->toScale(self::SCALE),
                'lead_time_days' => $days === null ? null : (int) $days,
                'order_by' => $needBy->copy()->subDays((int) ($days ?? 0))->format('Y-m-d'),
                // How many days of the planned production the free stock lasts at the pace the order needs it.
                'days_of_cover' => $perDay === null || $totalRemaining->isZero() ? null
                    : (string) $onHand->multipliedBy($perDay)->dividedBy($totalRemaining, 1, RoundingMode::Down),
            ];
        }

        foreach ($rows as $i => $row) {
            $worst = null;

            foreach ($row['materials'] as $m) {
                $ratio = BigDecimal::of($m['remaining'])->isZero() ? BigDecimal::one() : BigDecimal::of($m['covered'])->dividedBy($m['remaining'], 8, RoundingMode::Down);

                if (BigDecimal::of($m['shortfall'])->isPositive() && ($worst === null || $ratio->isLessThan($worst['ratio']))) {
                    $worst = ['ratio' => $ratio, 'm' => $m];
                }
            }

            $rows[$i]['covered'] = $worst === null;
            $rows[$i]['limiting_material'] = $worst === null ? null : $worst['m']['code'];
            $rows[$i]['shortfall'] = $worst === null ? '0.0000' : $worst['m']['shortfall'];
        }

        return ['batches' => $rows, 'materials' => $summary];
    }

    /**
     * What one batch may still draw of a material: its need less what was issued to it.
     *
     * @return array<int, string> material id => quantity
     */
    public static function remainingDraw(Order $order, int $batchId): array
    {
        $plan = $order->plan()->first();
        $batches = $order->batches()->orderBy('number')->get();

        if ($plan === null || $batches->doesntContain('id', $batchId)) {
            return [];
        }

        $drawn = self::drawn($order->id)[$batchId] ?? [];
        $result = [];

        foreach (DB::table('plan_materials')->where('order_plan_id', $plan->id)->get(['material_id', 'inputs']) as $row) {
            $need = self::needs($batches->all(), json_decode((string) $row->inputs, true) ?: [])[$batchId] ?? BigDecimal::zero();
            $left = $need->minus($drawn[$row->material_id] ?? '0');
            $result[(int) $row->material_id] = (string) ($left->isNegative() ? BigDecimal::zero() : $left)->toScale(self::SCALE);
        }

        return $result;
    }

    /**
     * Issued to each batch, net of returns.
     *
     * @return array<int, array<int, string>> batch id => material id => quantity
     */
    private static function drawn(int $orderId): array
    {
        $out = [];

        foreach (DB::select(<<<'SQL'
            select i.batch_id, l.material_id,
                   (sum(il.quantity) - coalesce(sum((select sum(sr.quantity) from store_returns sr where sr.issue_line_id = il.id)), 0))::numeric(20, 4) as total
            from issue_lines il
            join issues i on i.id = il.issue_id
            join lots l on l.id = il.lot_id
            where i.order_id = ? and i.batch_id is not null
            group by i.batch_id, l.material_id
            SQL, [$orderId]) as $row) {
            $out[(int) $row->batch_id][(int) $row->material_id] = (string) $row->total;
        }

        return $out;
    }

    /**
     * The need of each batch for one material: every line input is spread over the batches it applies to by pieces.
     *
     * @param  list<Batch>  $batches
     * @param  list<array<string, mixed>>  $inputs
     * @return array<int, BigDecimal> batch id => quantity
     */
    private static function needs(array $batches, array $inputs): array
    {
        $needs = [];

        foreach ($inputs as $input) {
            $scope = array_values(array_filter($batches, fn ($b) => empty($input['colour_id']) || (int) $b->colour_id === (int) $input['colour_id']));
            $pieces = array_sum(array_map(fn ($b) => (int) $b->quantity, $scope));

            if ($pieces === 0) {
                continue;
            }

            $total = BigDecimal::of((string) $input['rounded']);
            $left = $total;

            foreach ($scope as $k => $b) {
                $share = $k === count($scope) - 1 ? $left : $total->multipliedBy((int) $b->quantity)->dividedBy($pieces, self::SCALE, RoundingMode::HalfUp);
                $share = $share->isGreaterThan($left) ? $left : $share;
                $left = $left->minus($share);
                $needs[$b->id] = ($needs[$b->id] ?? BigDecimal::zero())->plus($share);
            }
        }

        return $needs;
    }
}
