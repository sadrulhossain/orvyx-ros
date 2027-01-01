<?php

namespace Database\Seeders;

use App\Models\Buyer;
use App\Models\Colour;
use App\Models\ColourRound;
use App\Models\Lay;
use App\Models\Line;
use App\Models\Location;
use App\Models\Lot;
use App\Models\Material;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PurchaseOrder;
use App\Models\QcDefect;
use App\Models\Size;
use App\Models\SizeSample;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Licence;
use App\Support\Sampling;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;

/**
 * One order from quotation to closing. Every step is the request the screen itself sends, made as the role that does
 * the job, so the same rules apply. The values are explained field by field in docs/SAMPLE-ORDER.md.
 * Run `php artisan db:seed --class=SampleOrderSeeder`; it does nothing the second time and is refused in production.
 */
class SampleOrderSeeder extends Seeder
{
    public const ORDER = 'SAMPLE-1001';

    private const SIZE_RATIO = ['S' => 2, 'M' => 4, 'L' => 4, 'XL' => 2];

    /** Lays of one batch each: 10 plies x 12 pieces, and 10 cartons of one batch. */
    private const BATCHES = 10;

    private const PIECES = 120;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data is not for a production installation.');
        }

        $this->call([DemoMasterDataSeeder::class, RoleUsersSeeder::class]);

        if (Order::query()->where('number', self::ORDER)->exists()) {
            $this->command?->warn('Order '.self::ORDER.' is there already; nothing was added.');

            return;
        }

        // The seeder makes far more requests a minute than a person does.
        RateLimiter::for('api', fn () => Limit::none());

        DB::transaction(fn () => $this->cycle());
    }

    private function cycle(): void
    {
        $day = fn (int $offset): string => now((string) config('inventory.timezone'))->addDays($offset)->toDateString();
        $id = fn (string $model, string $column, string $value): int => (int) $model::query()->where($column, $value)->valueOrFail('id');

        $buyer = $id(Buyer::class, 'code', 'BUY-01');
        $navy = $id(Colour::class, 'name', 'Navy');
        $sizes = [];

        foreach (self::SIZE_RATIO as $name => $pieces) {
            $sizes[$id(Size::class, 'name', $name)] = $pieces;
        }

        $fabric = $id(Material::class, 'code', 'FAB-004');
        $button = $id(Material::class, 'code', 'BTN-001');
        $label = $id(Material::class, 'code', 'LBL-001');
        $line = fn (string $code): int => $id(Line::class, 'code', $code);

        // Store locations.
        foreach (['SAMPLE-FAB' => ['Fabric rack 1', 'fabric'], 'SAMPLE-TRM' => ['Trims bin 1', 'trims']] as $code => [$name, $division]) {
            if (! Location::query()->where('code', $code)->exists()) {
                $this->send('store_manager', 'POST', 'locations', ['code' => $code, 'name' => $name, 'division' => $division]);
            }
        }

        $rack = $id(Location::class, 'code', 'SAMPLE-FAB');
        $bin = $id(Location::class, 'code', 'SAMPLE-TRM');

        // 1. Style and its bill of materials (consumption is per piece).
        $style = $this->send('merchandiser', 'POST', 'styles', [
            'code' => 'SAMPLE-SHIRT', 'name' => 'Men\'s woven shirt', 'buyer_id' => $buyer, 'garment_type' => 'woven_shirt',
        ])['id'];
        $this->send('merchandiser', 'PUT', "styles/{$style}/bom", ['lines' => [
            ['material_id' => $fabric, 'consumption' => '1.75', 'wastage_percent' => '3'],
            ['material_id' => $button, 'consumption' => '0.0556', 'wastage_percent' => '2'],
            ['material_id' => $label, 'consumption' => '1', 'wastage_percent' => '2'],
        ]]);

        // 2. Quotation (goods and costs are per batch of 12 pieces), confirmed into the order.
        $quotation = $this->send('merchandiser', 'POST', 'quotations', [
            'number' => 'SAMPLE-Q1', 'style_id' => $style, 'currency' => 'BDT', 'order_quantity' => self::PIECES, 'production_days' => 5,
        ])['id'];
        $this->send('merchandiser', 'PUT', "quotations/{$quotation}/sheet", [
            'goods' => [
                ['material_id' => $fabric, 'description' => 'Cotton poplin', 'unit_label' => 'yd', 'quantity' => '21.63', 'unit_price' => '220'],
                ['material_id' => $button, 'description' => 'Shirt button', 'unit_label' => 'grs', 'quantity' => '0.6806', 'unit_price' => '180'],
                ['material_id' => $label, 'description' => 'Main label', 'unit_label' => 'pcs', 'quantity' => '12.24', 'unit_price' => '2'],
            ],
            'lumps' => [['description' => 'Carton and poly', 'amount' => '120']],
            'costs' => ['salary' => '900', 'utility' => '120', 'commercial' => '80', 'transport' => '100'],
            'profit_percent' => '10',
            'colours' => [['colour_id' => $navy, 'quantity' => self::PIECES]],
            'size_ratio' => array_map(fn (int $size, int $pieces) => ['size_id' => $size, 'pieces' => $pieces], array_keys($sizes), $sizes),
        ]);
        $this->send('merchandiser', 'POST', "quotations/{$quotation}/confirm", [
            'number' => self::ORDER, 'buyer_po' => 'NW-PO-5521', 'order_date' => $day(-30), 'delivery_date' => $day(10),
        ]);
        $order = Order::query()->where('number', self::ORDER)->sole();

        // 3. Buyer's approval of the sample (cutting is refused without it), then the plan.
        $this->send('merchandiser', 'PUT', "orders/{$order->id}/approval", [
            'approval_date' => $day(-28), 'approval_reference' => 'Email of the fit sample approval', 'approved_by' => 'Emma Clarke',
        ]);
        $this->send('planner', 'PUT', "orders/{$order->id}/plan", [
            'material_need_by' => $day(-15), 'cutting_start' => $day(-8), 'sewing_start' => $day(-6), 'finishing_start' => $day(-3),
        ]);

        // Every good in every colour: a supplier's offer, and a piece approved by the buyer before it may be bought.
        if (Licence::has('sampling')) {
            $goods = Sampling::goods($order);

            foreach ([$fabric => ['SUP-02', '220'], $button => ['SUP-04', '180'], $label => ['SUP-04', '2']] as $material => [$code, $price]) {
                $this->send('purchase_officer', 'POST', "sampling/orders/{$order->id}/offers", [
                    'material_id' => $material, 'supplier_id' => $id(Supplier::class, 'code', $code), 'price' => $price, 'currency' => 'BDT', 'lead_time_days' => 7,
                ]);

                foreach ($goods[$material] as $colour) {
                    $this->send('merchandiser', 'POST', "sampling/orders/{$order->id}/colour-rounds", ['material_id' => $material, 'colour_id' => $colour, 'sent_date' => $day(-27), 'reference' => 'Courier SMPL-1']);
                    $round = ColourRound::query()->where('order_id', $order->id)->latest('id')->firstOrFail();
                    $this->send('merchandiser', 'PATCH', "sampling/colour-rounds/{$round->id}", ['status' => 'approved', 'decided_date' => $day(-24)]);
                }
            }
        }

        // The optional stations this order does not use.
        foreach ($this->send('planner', 'GET', "orders/{$order->id}/stages") as $stage) {
            if (in_array($stage['key'], ['thread_cutting', 'thread_qc', 'button_qc', 'washing', 'label_attach', 'label_qc', 'iron_qc'], true)) {
                $this->send('planner', 'PATCH', "orders/{$order->id}/stages/{$stage['id']}", ['enabled' => false]);
            }
        }

        // 4. Requisition from the plan, approved.
        $requisition = $this->send('purchase_officer', 'POST', 'requisitions', [
            'order_id' => $order->id, 'from_order' => true, 'needed_by' => $day(-15),
        ])['id'];
        $this->send('purchase_officer', 'PATCH', "requisitions/{$requisition}/status", ['status' => 'submitted']);
        $this->send('general_manager', 'PATCH', "requisitions/{$requisition}/status", ['status' => 'approved']);

        // 5. One purchase order per supplier. Prices are stored in 1/10000 of a taka: 2200000 is 220.00.
        $purchases = [];

        foreach ([
            'SUP-02' => [[$fabric, '220', 2200000]],
            'SUP-04' => [[$button, '7', 1800000], [$label, '125', 20000]],
        ] as $code => $items) {
            $purchase = $this->send('purchase_officer', 'POST', 'purchase-orders', [
                'requisition_id' => $requisition, 'supplier_id' => $id(Supplier::class, 'code', $code),
                'order_date' => $day(-22), 'expected_date' => $day(-15), 'ownership' => 'own', 'currency' => 'BDT', 'payment_terms_days' => 30,
            ])['id'];
            $this->send('purchase_officer', 'PUT', "purchase-orders/{$purchase}/lines", ['lines' => array_map(
                fn (array $item) => ['material_id' => $item[0], 'quantity' => $item[1], 'unit_price' => $item[2]], $items,
            )]);
            $this->send('purchase_officer', 'PATCH', "purchase-orders/{$purchase}/status", ['status' => 'submitted']);
            $this->send('general_manager', 'PATCH', "purchase-orders/{$purchase}/status", ['status' => 'approved']);
            $purchases[$code] = PurchaseOrder::query()->findOrFail($purchase);
        }

        // 6. Check-in: the storekeeper enters what arrived, the store manager approves it into stock.
        foreach ([
            'SUP-02' => ['challan' => 'CH-778', 'invoice' => 'EWM-1042', 'amount' => 484000000, 'at' => $rack, 'shade' => 'A1'],
            'SUP-04' => ['challan' => 'CH-316', 'invoice' => 'PTA-207', 'amount' => 15100000, 'at' => $bin, 'shade' => null],
        ] as $code => $in) {
            $delivery = $this->send('storekeeper', 'POST', 'deliveries', [
                'purchase_order_id' => $purchases[$code]->id, 'received_date' => $day(-16), 'challan_number' => $in['challan'],
                'invoice_number' => $in['invoice'], 'invoice_date' => $day(-16), 'invoice_amount' => $in['amount'],
                'lines' => $purchases[$code]->lines()->get()->map(fn ($l) => [
                    'purchase_order_line_id' => $l->id, 'location_id' => $in['at'], 'quantity' => (string) $l->quantity, 'shade_lot' => $in['shade'],
                ])->all(),
            ])['id'];
            $this->send('store_manager', 'PATCH', "deliveries/{$delivery}/status", ['status' => 'approved']);
        }

        // 7. Inspection of the lots received.
        $lots = Lot::query()->where('order_id', $order->id)->get()->keyBy('material_id');

        foreach ($lots as $lot) {
            $this->send('storekeeper', 'POST', "lots/{$lot->id}/inspections", ['inspected_date' => $day(-15), 'result' => 'passed']);
        }

        // A size sample, made from a yard of the fabric received and approved by the buyer.
        if (Licence::has('sampling')) {
            $this->send('merchandiser', 'POST', "sampling/orders/{$order->id}/size-samples", ['size_id' => (int) $order->lines()->orderBy('id')->value('size_id'), 'pieces' => 1, 'requested_date' => $day(-14)]);
            $sample = SizeSample::query()->where('order_id', $order->id)->sole();
            $this->send('line_supervisor', 'PATCH', "sampling/size-samples/{$sample->id}/making", ['status' => 'in_making']);
            $this->send('storekeeper', 'POST', "sampling/size-samples/{$sample->id}/fabric", ['lot_id' => $lots[$fabric]->id, 'location_id' => $rack, 'quantity' => '1', 'issued_date' => $day(-14)]);
            $this->send('line_supervisor', 'PATCH', "sampling/size-samples/{$sample->id}/making", ['status' => 'ready']);
            $this->send('merchandiser', 'PATCH', "sampling/size-samples/{$sample->id}/buyer", ['status' => 'sent', 'date' => $day(-13), 'reference' => 'Courier SMPL-2']);
            $this->send('merchandiser', 'PATCH', "sampling/size-samples/{$sample->id}/buyer", ['status' => 'approved', 'date' => $day(-10)]);
        }

        // 8. Issue to the cutting section; what is left over comes back.
        $need = [$fabric => '218', $button => '7', $label => '125'];
        $request = $this->send('storekeeper', 'POST', 'issue-requests', [
            'order_id' => $order->id, 'destination_type' => 'section', 'destination' => 'Cutting', 'needed_by' => $day(-8),
        ])['id'];
        $this->send('storekeeper', 'PUT', "issue-requests/{$request}/lines", ['lines' => array_map(
            fn (int $material, string $quantity) => ['material_id' => $material, 'quantity' => $quantity], array_keys($need), $need,
        )]);
        $this->send('storekeeper', 'PATCH', "issue-requests/{$request}/status", ['status' => 'submitted']);
        $this->send('store_manager', 'PATCH', "issue-requests/{$request}/status", ['status' => 'approved']);
        $this->send('storekeeper', 'POST', "issue-requests/{$request}/issue", ['issued_date' => $day(-8), 'lines' => array_map(
            fn (int $material, string $quantity) => ['lot_id' => $lots[$material]->id, 'location_id' => $material === $fabric ? $rack : $bin, 'quantity' => $quantity],
            array_keys($need), $need,
        )]);

        // 9. Cutting: one lay of 10 plies, 12 pieces on the marker.
        $this->send('cutting_incharge', 'POST', "orders/{$order->id}/lays", [
            'line_id' => $line('CT-1'), 'material_id' => $fabric, 'colour_id' => $navy,
            'ratio' => array_map(fn (int $size, int $pieces) => ['size_id' => $size, 'pieces' => $pieces], array_keys($sizes), $sizes),
            'marker_length' => '21', 'marker_efficiency' => '84', 'lay_date' => $day(-7),
            'rolls' => [['roll_number' => 'R-1', 'shade_lot' => 'A1', 'plies' => self::BATCHES, 'fabric_used' => '212']],
        ]);
        $lay = (int) Lay::query()->where('order_id', $order->id)->valueOrFail('id');
        $this->send('cutting_incharge', 'POST', "lays/{$lay}/cut");

        // 10. Lines: load the sewing line, and say who works on which line.
        $this->send('planner', 'POST', 'line-allocations', [
            'order_id' => $order->id, 'line_id' => $line('SL-1'), 'stage_key' => 'assembly', 'quantity' => self::PIECES, 'start_date' => $day(-5), 'hourly_target' => 20,
        ]);

        foreach (['PL-1' => ['line_supervisor'], 'SL-1' => ['line_supervisor', 'quality_inspector'], 'PK-1' => ['finishing_packing_incharge']] as $code => $roles) {
            $this->send('planner', 'PUT', "line-staff/{$line($code)}", ['user_ids' => array_map(fn (string $role) => $this->user($role)->id, $roles)]);
        }

        // 11. Floor: the parts first, then the assembled shirt.
        $count = fn (string $code, string $stage, int $ago) => $this->send('line_supervisor', 'POST', 'floor/counts', [
            'order_id' => $order->id, 'line_id' => $line($code), 'stage_key' => $stage, 'work_date' => $day(-$ago), 'hour' => 10,
            'quantity_in' => self::PIECES, 'quantity_out' => self::PIECES,
        ]);

        foreach (['collar', 'cuff', 'sleeve', 'front', 'back'] as $part) {
            $count('PL-1', $part, 5);
        }

        $count('SL-1', 'assembly', 4);

        // Three shirts fail the end-of-line check and are reworked.
        $this->send('quality_inspector', 'POST', 'stations/inline_qc/checks', [
            'order_id' => $order->id, 'line_id' => $line('SL-1'), 'work_date' => $day(-4), 'checked' => self::PIECES,
            'defects' => [['process' => 'assembly', 'quantity' => 3]],
        ]);
        $defect = (int) QcDefect::query()->whereRelation('check', 'order_id', $order->id)->valueOrFail('id');
        $this->send('quality_inspector', 'POST', "qc-defects/{$defect}/outcomes", ['work_date' => $day(-3), 'reworked' => 3]);

        foreach (['button_attach' => 3, 'ironing' => 2] as $station => $ago) {
            $this->send('finishing_packing_incharge', 'PUT', "stations/{$station}/counts", [
                'order_id' => $order->id, 'work_date' => $day(-$ago), 'in' => self::PIECES, 'out' => self::PIECES,
            ]);
        }

        // 12. Packing: 10 cartons of 12, then the packing list.
        $this->send('finishing_packing_incharge', 'POST', "orders/{$order->id}/cartons", [
            'line_id' => $line('PK-1'), 'work_date' => $day(-1), 'hour' => 11, 'count' => self::BATCHES, 'weight_kg' => '4.5', 'dimensions' => '60x40x30 cm',
            'lines' => array_map(fn (int $size, int $pieces) => ['colour_id' => $navy, 'size_id' => $size, 'quantity' => $pieces], array_keys($sizes), $sizes),
        ]);
        $this->send('finishing_packing_incharge', 'POST', "orders/{$order->id}/packed");
        $list = $this->send('finishing_packing_incharge', 'POST', "orders/{$order->id}/packing-lists")['id'];

        // 13. Final inspection, then dispatch.
        $inspection = $this->send('quality_inspector', 'POST', 'inspections', [
            'order_id' => $order->id, 'inspection_date' => $day(-1), 'lot_quantity' => self::PIECES, 'sample_size' => 20, 'accept_limit' => 1,
        ])['id'];
        $this->send('quality_inspector', 'POST', "inspections/{$inspection}/result", ['defective' => 0]);
        $this->send('finishing_packing_incharge', 'POST', "packing-lists/{$list}/delivery", [
            'delivery_date' => $day(0), 'destination' => 'Chattogram port', 'vehicle' => 'DHAKA METRO-TA-11-2233', 'driver' => 'Karim',
        ]);

        // 14. Money: bill the buyer, then the receipt and the supplier payments, approved by the general manager.
        $amount = self::PIECES * (int) $order->refresh()->getAttribute('unit_price');
        $invoice = $this->send('accounts_officer', 'POST', 'buyer-invoices', [
            'buyer_id' => $buyer, 'order_id' => $order->id, 'number' => 'INV-SAMPLE-1', 'invoice_date' => $day(0), 'due_date' => $day(30),
            'amount' => $amount, 'currency' => 'BDT',
        ])['id'];
        $bank = $id(PaymentMethod::class, 'key', 'bank');
        $pay = function (array $data) use ($bank, $day): void {
            $payment = $this->send('accounts_officer', 'POST', 'payments', [...$data, 'payment_method_id' => $bank, 'payment_date' => $day(0), 'currency' => 'BDT'])['id'];
            $this->send('general_manager', 'PATCH', "payments/{$payment}/status", ['status' => 'approved']);
        };
        $pay([
            'direction' => 'buyer_receipt', 'buyer_id' => $buyer, 'amount' => $amount, 'transaction_number' => 'TT-90871',
            'allocations' => [['invoice_id' => $invoice, 'amount' => $amount]],
        ]);

        foreach (['SUP-02' => 484000000, 'SUP-04' => 15100000] as $code => $due) {
            $supplier = $id(Supplier::class, 'code', $code);
            $open = $this->send('accounts_officer', 'GET', "payments/open-invoices?direction=supplier_payment&party_id={$supplier}");
            $pay([
                'direction' => 'supplier_payment', 'supplier_id' => $supplier, 'amount' => $due, 'transaction_number' => "TXN-{$code}",
                'allocations' => [['invoice_id' => $open[0]['id'], 'amount' => $due]],
            ]);
        }

        // 15. Close the order, and the purchase orders that received everything.
        foreach ($purchases as $purchase) {
            $this->send('purchase_officer', 'PATCH', "purchase-orders/{$purchase->id}/status", ['status' => 'closed']);
        }

        $this->send('merchandiser', 'PATCH', "orders/{$order->id}/status", ['status' => 'closed']);
    }

    private function user(string $role): User
    {
        return User::query()->where('email', RoleUsersSeeder::email($role))->sole();
    }

    /**
     * Makes an API request as the demo user of a role and returns the response's data.
     *
     * @param  array<string, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function send(string $role, string $method, string $path, array $data = []): array
    {
        Auth::guard(ModuleSeeder::GUARD)->setUser($this->user($role));

        $response = app()->handle(Request::create("/api/v1/{$path}", $method, server: [
            'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json',
        ], content: $data === [] ? null : (string) json_encode($data)));

        if ($response->getStatusCode() >= 300) {
            throw new RuntimeException("{$method} {$path} as {$role}: {$response->getStatusCode()} {$response->getContent()}");
        }

        return (array) (json_decode((string) $response->getContent(), true)['data'] ?? []);
    }
}
