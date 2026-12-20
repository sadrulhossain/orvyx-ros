<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\OrderIssues;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Material on the floor for an order: what the store has issued to it, net of returns. */
class MaterialReceiptController extends Controller
{
    /** What the planned order needs against what the store has issued */
    public function index(Order $order): JsonResponse
    {
        Gate::authorize('material_readiness.view');

        $plan = $order->plan()->first();
        $issued = OrderIssues::sql();

        // Computed in the database to keep the decimals exact.
        $materials = $plan === null ? [] : DB::select(<<<SQL
            select p.material_id, m.code, m.name, u.code as unit_code, p.required_quantity, p.raw_quantity, p.rounding_loss,
                   p.purchase_quantity, pu.code as purchase_unit_code, p.inputs,
                   coalesce(r.total, 0)::numeric(18,4) as received_quantity,
                   greatest(p.required_quantity - coalesce(r.total, 0), 0)::numeric(18,4) as shortage_quantity
            from plan_materials p
            join materials m on m.id = p.material_id
            join units u on u.id = m.unit_id
            left join units pu on pu.id = p.purchase_unit_id
            left join ({$issued}) r on r.material_id = p.material_id and r.order_id = ?
            where p.order_plan_id = ?
            order by m.code
            SQL, [$order->id, $plan->id]);

        $issues = DB::select(<<<'SQL'
            select i.id, i.number, i.issued_date, i.destination, b.number as batch_number, m.code as material_code, il.quantity
            from issues i
            join issue_lines il on il.issue_id = i.id
            join lots l on l.id = il.lot_id
            join materials m on m.id = l.material_id
            left join batches b on b.id = i.batch_id
            where i.order_id = ?
            order by i.issued_date desc, i.id desc, m.code
            SQL, [$order->id]);

        return response()->json(['data' => [
            'status' => $order->status,
            'plan' => $plan === null ? null : [
                'batch_size' => $plan->batch_size,
                'material_need_by' => $plan->material_need_by->format('Y-m-d'),
                'cutting_start' => $plan->cutting_start->format('Y-m-d'),
                'sewing_start' => $plan->sewing_start?->format('Y-m-d'),
                'finishing_start' => $plan->finishing_start?->format('Y-m-d'),
            ],
            'default_batch_size' => config('orders.batch_size'),
            'batches' => $order->batches()->count(),
            'size_ratio' => $order->size_ratio ?? [],
            'materials' => array_map(function (object $m): object {
                $m->inputs = $m->inputs === null ? [] : json_decode($m->inputs, true);

                return $m;
            }, $materials),
            'issues' => $issues,
        ]]);
    }
}
