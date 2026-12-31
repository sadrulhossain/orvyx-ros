<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LayStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SaveApprovalRequest;
use App\Http\Requests\Api\V1\SaveOrderSplitRequest;
use App\Http\Requests\Api\V1\SavePackingRuleRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Models\PackingRule;
use App\Support\Bom;
use App\Support\Orders;
use App\Support\OrderSplit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** What an order is made of: quantities, materials, packing, the buyer's approval and its status. */
class OrderBreakdownController extends Controller
{
    /**
     * Save the colour and size breakdown
     *
     * Send every line: lines left out are removed.
     */
    public function lines(Request $request, Order $order): OrderResource
    {
        Gate::authorize('update', $order);
        Orders::assertEditable($order);

        /** @var list<array{colour_id: int, size_id: int, quantity: int}> $lines */
        $lines = $request->validate([
            'lines' => ['present', 'array', 'max:500'],
            'lines.*.colour_id' => ['required', 'integer', 'exists:colours,id'],
            'lines.*.size_id' => ['required', 'integer', 'exists:sizes,id'],
            'lines.*.quantity' => ['required', 'integer', 'between:1,10000000'],
        ])['lines'];
        Orders::syncLines($order, $lines);

        return $this->detail($order);
    }

    /**
     * Split the quantity across colours and the batch size ratio
     *
     * Replaces the colour and size breakdown: equal shares by colour unless each colour has a quantity.
     */
    public function split(SaveOrderSplitRequest $request, Order $order): OrderResource
    {
        Orders::assertEditable($order);
        $data = $request->validated();
        $ratio = [];
        $perColour = [];

        foreach ($data['size_ratio'] as $row) {
            $ratio[(int) $row['size_id']] = (int) $row['pieces'];
        }

        foreach ($data['colours'] as $row) {
            if (isset($row['quantity'])) {
                $perColour[(int) $row['colour_id']] = (int) $row['quantity'];
            }
        }

        $colours = array_values(array_map(fn (array $row) => (int) $row['colour_id'], $data['colours']));

        DB::transaction(function () use ($order, $data, $ratio, $colours, $perColour): void {
            Orders::syncLines($order, OrderSplit::lines((int) $data['quantity'], $colours, $ratio, $perColour));
            $order->update(['size_ratio' => $ratio]);
        });

        return $this->detail($order);
    }

    /**
     * Save the order's bill of materials
     *
     * Send every line: lines left out are removed.
     */
    public function bom(Request $request, Order $order): OrderResource
    {
        Gate::authorize('update', $order);
        Orders::assertEditable($order);
        $validator = Validator::make($request->all(), Bom::rules());
        $validator->after(Bom::noRepeats(...));

        /** @var list<array<string, mixed>> $lines */
        $lines = array_values((array) $validator->validate()['lines']);

        if ($lines === [] && $order->status !== OrderStatus::Draft->value) {
            throw ValidationException::withMessages(['lines' => 'A confirmed order needs a bill of materials.']);
        }

        Bom::sync($order->bomLines(), $lines);

        return $this->detail($order);
    }

    /** Replace the order's bill of materials with the style's current one */
    public function copyBom(Order $order): OrderResource
    {
        Gate::authorize('update', $order);
        Orders::assertEditable($order);

        if ($order->style()->sole()->bomLines()->doesntExist()) {
            throw ValidationException::withMessages(['order' => 'The style has no bill of materials yet.']);
        }

        Orders::copyBom($order);

        return $this->detail($order);
    }

    /** Set how the order is packed into cartons */
    public function packing(SavePackingRuleRequest $request, Order $order): OrderResource
    {
        Orders::assertOpen($order);
        $data = $request->validated();
        PackingRule::query()->firstOrNew(['order_id' => $order->id])
            ->fill([...$data, 'size_ratio' => $data['size_ratio'] ?? null])->save();

        return $this->detail($order);
    }

    /** Record the buyer's approval */
    public function approve(SaveApprovalRequest $request, Order $order): OrderResource
    {
        Orders::assertOpen($order);
        $order->update($request->validated());

        return $this->detail($order);
    }

    /** Take back an approval entered by mistake */
    public function unapprove(Order $order): OrderResource
    {
        Gate::authorize('update', $order);
        Orders::assertOpen($order);

        if ($order->lays()->where('status', LayStatus::Cut->value)->exists()) {
            throw ValidationException::withMessages(['order' => 'Fabric of this order is already cut.']);
        }

        $order->update(['approval_date' => null, 'approval_reference' => null, 'approved_by' => null]);

        return $this->detail($order);
    }

    /** Move an order to another status. `planned` is set by saving the order plan. */
    public function status(Request $request, Order $order): OrderResource
    {
        Gate::authorize('update', $order);
        $status = $request->validate(['status' => ['required', Rule::in($order->nextStatuses())]])['status'];

        // Closing needs the general manager's approval.
        if ($status === OrderStatus::Closed->value) {
            Gate::authorize('orders.close');
        }
        Orders::setStatus($order, (string) $status);

        return $this->detail($order);
    }

    private function detail(Order $order): OrderResource
    {
        return new OrderResource($order->load(OrderController::DETAIL));
    }
}
