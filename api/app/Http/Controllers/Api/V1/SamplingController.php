<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ColourRoundStatus;
use App\Enums\DeliveryStatus;
use App\Enums\LcStatus;
use App\Enums\SizeSampleStatus;
use App\Http\Controllers\Controller;
use App\Models\ColourRound;
use App\Models\Delivery;
use App\Models\LetterOfCredit;
use App\Models\MaterialSample;
use App\Models\Order;
use App\Models\SizeSample;
use App\Models\SupplierOffer;
use App\Support\Money;
use App\Support\Orders;
use App\Support\Sampling;
use App\Support\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Goods procurement: supplier offers, samples, the buyer's decisions and letters of credit. */
class SamplingController extends Controller
{
    public const DATE = ['required', 'date_format:Y-m-d', 'before_or_equal:tomorrow'];

    /** Pending samples, letters of credit near their deadline and the open orders */
    public function index(): JsonResponse
    {
        $number = fn (string $table) => DB::table($table)->join('orders', 'orders.id', '=', "{$table}.order_id")->orderBy("{$table}.id");
        $pending = [
            ...$number('material_samples')->join('materials', 'materials.id', '=', 'material_samples.material_id')->join('colours', 'colours.id', '=', 'material_samples.colour_id')->whereNull('received_date')
                ->get(['order_id', 'orders.number', 'materials.name as item', 'colours.name as detail', 'requested_date as since'])
                ->map(fn (object $r) => [...(array) $r, 'waiting_for' => 'Sample from the supplier']),
            ...$number('colour_rounds')->join('materials', 'materials.id', '=', 'colour_rounds.material_id')->join('colours', 'colours.id', '=', 'colour_rounds.colour_id')->where('colour_rounds.status', ColourRoundStatus::Sent->value)
                ->get(['order_id', 'orders.number', 'materials.name as item', 'colours.name as detail', 'sent_date as since'])
                ->map(fn (object $r) => [...(array) $r, 'waiting_for' => "Buyer's decision on the colour"]),
            ...$number('size_samples')->join('sizes', 'sizes.id', '=', 'size_id')->whereNotIn('size_samples.status', [SizeSampleStatus::Approved->value, SizeSampleStatus::Returned->value])
                ->get(['order_id', 'orders.number', 'sizes.code as detail', 'size_samples.status', 'requested_date as since', 'round'])
                ->map(fn (object $r) => ['order_id' => $r->order_id, 'number' => $r->number, 'item' => "Size sample, round {$r->round}", 'detail' => $r->detail, 'since' => $r->since, 'waiting_for' => match ($r->status) {
                    SizeSampleStatus::Requested->value => 'The floor to start it',
                    SizeSampleStatus::InMaking->value => 'The floor to finish it',
                    SizeSampleStatus::Ready->value => 'Sending to the buyer',
                    default => "Buyer's decision",
                }]),
        ];
        $orders = Order::query()->with('buyer')->orderByDesc('id')->get()->filter->isOpen();

        return response()->json(['data' => [
            'pending' => $pending,
            'credits' => Sampling::dueCredits()->map(fn (LetterOfCredit $c) => $this->creditRow($c) + ['number_of_order' => $orders->find($c->getAttribute('order_id'))?->getAttribute('number')])->all(),
            'orders' => $orders->map(fn (Order $o) => ['id' => $o->id, 'number' => $o->getAttribute('number'), 'buyer' => $o->buyer?->name])->values()->all(),
        ]]);
    }

    /** One order: each good, its colours and rounds, size samples, letters of credit and the bulk approval */
    public function show(Order $order): JsonResponse
    {
        return $this->detail($order);
    }

    /** Record a supplier's offer for a good */
    public function offer(Request $request, Order $order): JsonResponse
    {
        Orders::assertOpen($order);
        $data = $request->validate([
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'price' => ['required', 'numeric', 'gt:0', 'lt:1000000000', 'decimal:0,4'],
            ...$this->money($request),
            'lead_time_days' => ['required', 'integer', 'between:0,730'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        Sampling::assertOnOrder($order, (int) $data['material_id']);
        SupplierOffer::query()->create([...$data, 'price' => Money::toStored((string) $data['price']), 'exchange_rate' => $data['currency'] === 'BDT' ? '1' : $data['exchange_rate'], 'order_id' => $order->id, 'recorded_by' => Station::actorId()]);

        return $this->detail($order);
    }

    /** Remove an offer entered by mistake */
    public function removeOffer(SupplierOffer $offer): Response
    {
        $offer->delete();

        return response()->noContent();
    }

    /** Ask for a sample of a good in one colour */
    public function materialSample(Request $request, Order $order): JsonResponse
    {
        Orders::assertOpen($order);
        $data = $request->validate([
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'colour_id' => ['required', 'integer', 'exists:colours,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'lt:100000', 'decimal:0,4'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'requested_date' => self::DATE,
        ]);
        Sampling::assertOnOrder($order, (int) $data['material_id'], (int) $data['colour_id']);
        MaterialSample::query()->create([...$data, 'order_id' => $order->id, 'recorded_by' => Station::actorId()]);

        return $this->detail($order);
    }

    /** Record that a material sample arrived */
    public function receive(Request $request, MaterialSample $sample): JsonResponse
    {
        $order = Order::query()->findOrFail($sample->getAttribute('order_id'));
        Orders::assertOpen($order);
        $sample->update($request->validate(['received_date' => self::DATE]));

        return $this->detail($order);
    }

    /** Send a piece of a colour to the buyer */
    public function sendColour(Request $request, Order $order): JsonResponse
    {
        Orders::assertOpen($order);
        Sampling::sendColour($order, $request->validate([
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'colour_id' => ['required', 'integer', 'exists:colours,id'],
            'sent_date' => self::DATE,
            'reference' => ['required', 'string', 'max:100'],
        ]));

        return $this->detail($order);
    }

    /** Record the buyer's decision on a colour */
    public function decideColour(Request $request, ColourRound $round): JsonResponse
    {
        $order = Order::query()->findOrFail($round->getAttribute('order_id'));
        Orders::assertOpen($order);
        Sampling::decideColour($round, $request->validate([
            'status' => ['required', Rule::in([ColourRoundStatus::Approved->value, ColourRoundStatus::Returned->value])],
            'decided_date' => self::DATE,
            'comments' => ['nullable', 'required_if:status,'.ColourRoundStatus::Returned->value, 'string', 'max:1000'],
            'material_sample_id' => ['nullable', 'integer'],
        ]));

        return $this->detail($order);
    }

    /** Mark which supplier's sample the buyer approved */
    public function chooseSample(Request $request, ColourRound $round): JsonResponse
    {
        $order = Order::query()->findOrFail($round->getAttribute('order_id'));
        Orders::assertOpen($order);
        /** @var array{material_sample_id: int} $data */
        $data = $request->validate(['material_sample_id' => ['required', 'integer']]);
        Sampling::chooseSample($round, (int) $data['material_sample_id']);

        return $this->detail($order);
    }

    /** Ask the floor for a size sample; after a return this is the next round */
    public function sizeSample(Request $request, Order $order): JsonResponse
    {
        Orders::assertOpen($order);
        /** @var array{size_id: int, pieces: int, requested_date: string} $data */
        $data = $request->validate([
            'size_id' => ['required', 'integer', 'exists:sizes,id'],
            'pieces' => ['required', 'integer', 'between:1,100'],
            'requested_date' => self::DATE,
        ]);
        Sampling::requestSize($order, $data);

        return $this->detail($order);
    }

    /** The floor marks a size sample in making or ready */
    public function making(Request $request, SizeSample $sample): JsonResponse
    {
        return $this->move($sample, $request->validate(['status' => ['required', Rule::in([SizeSampleStatus::InMaking->value, SizeSampleStatus::Ready->value])]]));
    }

    /** Send a size sample to the buyer, or record what the buyer said */
    public function buyer(Request $request, SizeSample $sample): JsonResponse
    {
        return $this->move($sample, $request->validate([
            'status' => ['required', Rule::in([SizeSampleStatus::Sent->value, SizeSampleStatus::Approved->value, SizeSampleStatus::Returned->value])],
            'date' => self::DATE,
            'reference' => ['nullable', 'required_if:status,'.SizeSampleStatus::Sent->value, 'string', 'max:100'],
            'comments' => ['nullable', 'required_if:status,'.SizeSampleStatus::Returned->value, 'string', 'max:1000'],
        ]));
    }

    /** Issue fabric from stock to a size sample */
    public function fabric(Request $request, SizeSample $sample): JsonResponse
    {
        $order = Order::query()->findOrFail($sample->getAttribute('order_id'));
        Orders::assertOpen($order);
        /** @var array{lot_id: int, location_id: int, quantity: string, issued_date: string} $data */
        $data = $request->validate([
            'lot_id' => ['required', 'integer', 'exists:lots,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'lt:100000', 'decimal:0,4'],
            'issued_date' => self::DATE,
        ]);
        Sampling::issueFabric($sample, $data);

        return $this->detail($order);
    }

    /** Open a letter of credit for an order */
    public function credit(Request $request, Order $order): JsonResponse
    {
        Orders::assertOpen($order);
        Sampling::saveCredit($order, $this->creditData($request));

        return $this->detail($order);
    }

    /** Correct a letter of credit or move it on */
    public function updateCredit(Request $request, LetterOfCredit $credit): JsonResponse
    {
        $order = Order::query()->findOrFail($credit->getAttribute('order_id'));
        Sampling::saveCredit($order, $this->creditData($request, $credit), $credit);

        return $this->detail($order);
    }

    /** @return array<string, mixed> */
    private function creditData(Request $request, ?LetterOfCredit $credit = null): array
    {
        $rules = [
            'number' => ['required', 'string', 'max:60', Rule::unique('letters_of_credit', 'number')->ignore($credit?->id)],
            'bank' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'gt:0', 'lt:100000000000', 'decimal:0,4'],
            ...$this->money($request),
            'shipment_deadline' => ['required', 'date_format:Y-m-d'],
            'status' => ['sometimes', Rule::enum(LcStatus::class)],
            'imported' => ['sometimes', 'boolean'],
            'arrival_port' => ['nullable', 'string', 'max:100'],
            'delivery_id' => ['nullable', 'integer', 'exists:deliveries,id'],
        ];

        if ($credit !== null) {
            $rules = array_map(fn (array $r) => ['sometimes', ...$r], $rules);
        }

        $data = $request->validate($rules);

        return isset($data['amount']) ? [...$data, 'amount' => Money::toStored((string) $data['amount'])] : $data;
    }

    /** @return array<string, list<mixed>> */
    private function money(Request $request): array
    {
        return [
            'currency' => ['required', 'string', Rule::in(config('inventory.currencies'))],
            'exchange_rate' => [Rule::requiredIf(fn () => $request->input('currency', 'BDT') !== 'BDT'), 'nullable', 'numeric', 'gt:0', 'max:100000'],
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function move(SizeSample $sample, array $data): JsonResponse
    {
        $order = Order::query()->findOrFail($sample->getAttribute('order_id'));
        Orders::assertOpen($order);
        Sampling::moveSize($sample, $data);

        return $this->detail($order);
    }

    /** @return array<string, mixed> */
    private function creditRow(LetterOfCredit $c): array
    {
        return [
            ...$c->only(['id', 'order_id', 'number', 'bank', 'currency', 'exchange_rate', 'imported', 'arrival_port', 'delivery_id']),
            'amount' => Money::toAmount((int) $c->getAttribute('amount')),
            'shipment_deadline' => $c->getAttribute('shipment_deadline')->format('Y-m-d'),
            'status' => $c->getAttribute('status')->value,
        ];
    }

    private function detail(Order $order): JsonResponse
    {
        $goods = Sampling::goods($order);
        $where = ['order_id' => $order->id];
        $names = fn (string $table, string $column = 'name') => DB::table($table)->pluck($column, 'id');
        $materials = DB::table('materials as m')->leftJoin('material_categories as c', 'c.id', '=', 'm.material_category_id')->whereIn('m.id', array_keys($goods))->orderBy('m.name')->get(['m.id', 'm.code', 'm.name', 'm.unit_id', 'c.division']);
        [$colours, $sizes, $suppliers, $units, $users] = [$names('colours'), $names('sizes', 'code'), $names('suppliers'), $names('units', 'code'), $names('users')];
        $day = fn ($date) => $date?->format('Y-m-d');
        $offers = SupplierOffer::query()->where($where)->orderBy('price')->get();
        $requests = MaterialSample::query()->where($where)->orderBy('id')->get();
        $rounds = ColourRound::query()->where($where)->orderBy('id')->get();
        $samples = SizeSample::query()->where($where)->orderBy('size_id')->orderBy('round')->get();
        $used = DB::table('size_sample_issues as i')->join('lots as l', 'l.id', '=', 'i.lot_id')->whereIn('i.size_sample_id', $samples->modelKeys())->orderBy('i.id')->get(['i.size_sample_id', 'l.number as lot', 'i.quantity', 'i.issued_date', 'l.material_id']);
        $fabric = $materials->where('division', 'fabric')->pluck('id');
        $stock = DB::table('stock_entries as e')->join('locations as loc', 'loc.id', '=', 'e.location_id')->join('lots as l', 'l.id', '=', 'e.lot_id')
            ->whereIn('e.material_id', $fabric)->groupBy('e.lot_id', 'l.number', 'e.material_id', 'loc.id', 'loc.code')->havingRaw('sum(e.quantity) > 0')->orderBy('e.lot_id')
            ->selectRaw('e.lot_id, l.number as lot, e.material_id, loc.id as location_id, loc.code as location, sum(e.quantity)::numeric(20, 4) as quantity')->get();

        return response()->json(['data' => [
            'order' => [
                'id' => $order->id, 'number' => $order->getAttribute('number'), 'buyer' => $order->buyer?->name, 'open' => $order->isOpen(),
                'colour_approval_required' => (bool) $order->getAttribute('colour_approval_required'),
                'goods_received' => Sampling::goodsReceived($order),
                'approval' => $order->approval_date === null ? null : ['date' => $day($order->approval_date), 'reference' => $order->getAttribute('approval_reference'), 'by' => $order->getAttribute('approved_by')],
            ],
            'sizes' => $order->lines()->pluck('size_id')->unique()->values()->map(fn ($id) => ['id' => (int) $id, 'code' => $sizes[$id] ?? ''])->all(),
            'goods' => $materials->map(fn (object $m) => [
                'material_id' => $m->id, 'code' => $m->code, 'name' => $m->name, 'unit_id' => $m->unit_id,
                'offers' => $offers->where('material_id', $m->id)->values()->map(fn (SupplierOffer $o) => [
                    'id' => $o->id, 'supplier' => $suppliers[$o->getAttribute('supplier_id')] ?? '', 'price' => Money::toAmount((int) $o->getAttribute('price')), 'currency' => $o->getAttribute('currency'),
                    'lead_time_days' => $o->getAttribute('lead_time_days'), 'note' => $o->getAttribute('note'),
                ])->all(),
                'colours' => array_map(fn (int $colour) => [
                    'colour_id' => $colour, 'name' => $colours[$colour] ?? '',
                    'approved' => $rounds->contains(fn (ColourRound $r) => $r->getAttribute('material_id') === $m->id && $r->getAttribute('colour_id') === $colour && $r->getAttribute('status') === ColourRoundStatus::Approved),
                    'requests' => $requests->where('material_id', $m->id)->where('colour_id', $colour)->values()->map(fn (MaterialSample $s) => [
                        'id' => $s->id, 'supplier' => $suppliers[$s->getAttribute('supplier_id')] ?? null, 'quantity' => (string) $s->getAttribute('quantity'), 'unit' => $units[$s->getAttribute('unit_id')] ?? '',
                        'requested_date' => $day($s->getAttribute('requested_date')), 'received_date' => $day($s->getAttribute('received_date')),
                        'approved' => $rounds->contains(fn (ColourRound $r) => $r->getAttribute('material_sample_id') === $s->id),
                    ])->all(),
                    'rounds' => $rounds->where('material_id', $m->id)->where('colour_id', $colour)->values()->map(fn (ColourRound $r) => [
                        'id' => $r->id, 'material_sample_id' => $r->getAttribute('material_sample_id'), 'sent_date' => $day($r->getAttribute('sent_date')), 'reference' => $r->getAttribute('reference'), 'status' => $r->getAttribute('status')->value,
                        'decided_date' => $day($r->getAttribute('decided_date')), 'comments' => $r->getAttribute('comments'),
                        'recorded_by' => $users[$r->getAttribute('recorded_by')] ?? null, 'decided_by' => $users[$r->getAttribute('decided_by')] ?? null,
                    ])->all(),
                ], $goods[$m->id]),
            ])->values()->all(),
            'size_samples' => $samples->map(fn (SizeSample $s) => [
                'id' => $s->id, 'size_id' => $s->getAttribute('size_id'), 'size' => $sizes[$s->getAttribute('size_id')] ?? '', 'round' => $s->getAttribute('round'), 'pieces' => $s->getAttribute('pieces'),
                'status' => $s->getAttribute('status')->value, 'requested_date' => $day($s->getAttribute('requested_date')), 'sent_date' => $day($s->getAttribute('sent_date')), 'reference' => $s->getAttribute('reference'),
                'decided_date' => $day($s->getAttribute('decided_date')), 'comments' => $s->getAttribute('comments'),
                'recorded_by' => $users[$s->getAttribute('recorded_by')] ?? null, 'decided_by' => $users[$s->getAttribute('decided_by')] ?? null,
                'sample_use' => $used->where('size_sample_id', $s->id)->values()->all(),
            ])->all(),
            'fabric_stock' => $stock->all(),
            'credits' => LetterOfCredit::query()->where($where)->orderBy('shipment_deadline')->get()->map(fn (LetterOfCredit $c) => $this->creditRow($c))->all(),
            'deliveries' => Sampling::deliveries($order)->where('status', '!=', DeliveryStatus::Rejected->value)->orderBy('id')->get()->map(fn (Delivery $d) => ['id' => $d->id, 'number' => $d->getAttribute('number')])->all(),
        ]]);
    }
}
