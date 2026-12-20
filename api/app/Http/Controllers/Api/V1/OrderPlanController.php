<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SavePlanRequest;
use App\Models\Batch;
use App\Models\Order;
use App\Models\PlanMaterial;
use App\Models\Unit;
use App\Support\BatchCoverage;
use App\Support\OrderPlanner;
use App\Support\Orders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderPlanController extends Controller
{
    /** Show an order's plan: key dates, what each material requires and how many batches there are */
    public function show(Order $order): JsonResponse
    {
        return $this->respond($order);
    }

    /**
     * Plan the order
     *
     * Works out what each material requires from the order's bill of materials, cuts the quantities into batches of
     * one colour and marks the order planned. Saving again recalculates both.
     */
    public function save(SavePlanRequest $request, Order $order, OrderPlanner $planner): JsonResponse
    {
        $planner->plan($order, $request->validated());

        return $this->respond($order->refresh());
    }

    /** Remove the plan so quantities and materials can change again */
    public function destroy(Order $order, OrderPlanner $planner): JsonResponse
    {
        $planner->unplan($order);

        return $this->respond($order->refresh());
    }

    /** The batches of a planned order */
    public function batches(Order $order): JsonResponse
    {
        return response()->json(['data' => $order->batches()->with(['colour', 'size'])->get()->map(fn (Batch $b) => [
            'id' => $b->id,
            'number' => $b->number,
            'colour' => $b->colour?->name,
            'size' => $b->size?->name,
            'quantity' => $b->quantity,
            'shade_lot' => $b->shade_lot,
        ])->values()]);
    }

    /**
     * Whether the stock held covers each batch
     *
     * Per batch: the limiting material, the shortfall and, per material, what is still to draw, when to order and the days of cover.
     */
    public function coverage(Order $order): JsonResponse
    {
        return response()->json(['data' => BatchCoverage::forOrder($order)]);
    }

    /** Record a batch's shade lot */
    public function batch(Request $request, Order $order, Batch $batch): JsonResponse
    {
        Orders::assertOpen($order);
        abort_unless($batch->order_id === $order->id, 404);
        $batch->update($request->validate(['shade_lot' => ['present', 'nullable', 'string', 'max:40']]));

        return $this->batches($order);
    }

    private function respond(Order $order): JsonResponse
    {
        $plan = $order->plan()->with(['materials.material.unit'])->first();
        $units = $plan?->materials->pluck('purchase_unit_id')->filter()->isNotEmpty()
            ? Unit::query()->whereIn('id', $plan->materials->pluck('purchase_unit_id')->filter())->pluck('code', 'id')
            : collect();

        return response()->json(['data' => [
            'order' => [
                'id' => $order->id,
                'number' => $order->number,
                'status' => $order->status,
                'buyer' => $order->buyer?->name,
                'style' => $order->style?->code,
                'delivery_date' => $order->delivery_date?->toDateString(),
                'total_quantity' => (int) $order->lines()->sum('quantity'),
            ],
            'plan' => $plan === null ? null : [
                'batch_size' => $plan->batch_size,
                'material_need_by' => $plan->material_need_by?->toDateString(),
                'cutting_start' => $plan->cutting_start?->toDateString(),
                'sewing_start' => $plan->sewing_start?->toDateString(),
                'finishing_start' => $plan->finishing_start?->toDateString(),
            ],
            'materials' => $plan === null ? [] : $plan->materials->map(fn (PlanMaterial $line) => [
                'material_id' => $line->material_id,
                'code' => $line->material?->code,
                'name' => $line->material?->name,
                'unit' => $line->material?->unit?->getAttribute('code'),
                'required' => $line->required_quantity,
                'raw' => $line->raw_quantity,
                'rounding_loss' => $line->rounding_loss,
                'purchase_quantity' => $line->purchase_quantity,
                'purchase_unit' => $units->get($line->purchase_unit_id),
                'inputs' => $line->inputs ?? [],
            ])->all(),
            'batch_count' => $order->batches()->count(),
        ]]);
    }
}
