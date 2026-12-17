<?php

namespace App\Models;

use App\Contracts\Attachable;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $order_date
 * @property Carbon|null $delivery_date
 * @property Carbon|null $approval_date
 */
#[Fillable(['number', 'buyer_id', 'style_id', 'buyer_po', 'order_date', 'delivery_date', 'currency', 'exchange_rate', 'size_ratio', 'notes', 'approval_date', 'approval_reference', 'approved_by'])]
class Order extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft', 'currency' => 'BDT'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['order_date' => 'date', 'delivery_date' => 'date', 'approval_date' => 'date', 'exchange_rate' => 'decimal:6', 'unit_price' => 'integer', 'production_days' => 'integer', 'is_abnormal' => 'boolean', 'size_ratio' => 'array'];
    }

    /**
     * Statuses this order may move to (config/inventory.php).
     *
     * @return list<string>
     */
    public function nextStatuses(): array
    {
        return (array) config("inventory.flows.order.{$this->status}", []);
    }

    /** A closed or cancelled order no longer changes. */
    public function isLocked(): bool
    {
        return $this->nextStatuses() === [];
    }

    /** Quantities, bill of materials and certifications can still change. */
    public function isEditable(): bool
    {
        return in_array($this->status, (array) config('orders.editable_statuses'), true);
    }

    /** @return BelongsTo<Buyer, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    /** @return BelongsTo<Style, $this> */
    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    /** @return HasMany<OrderLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class)->orderBy('id');
    }

    /** @return HasMany<OrderBomLine, $this> */
    public function bomLines(): HasMany
    {
        return $this->hasMany(OrderBomLine::class)->orderBy('id');
    }

    /** @return HasMany<MaterialReceipt, $this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(MaterialReceipt::class);
    }

    /** @return HasMany<OrderStage, $this> */
    public function stages(): HasMany
    {
        return $this->hasMany(OrderStage::class);
    }

    /** @return HasMany<LineAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(LineAllocation::class);
    }

    /** @return HasMany<Lay, $this> */
    public function lays(): HasMany
    {
        return $this->hasMany(Lay::class);
    }

    /** @return HasMany<Bundle, $this> */
    public function bundles(): HasMany
    {
        return $this->hasMany(Bundle::class);
    }

    /** @return HasMany<Carton, $this> */
    public function cartons(): HasMany
    {
        return $this->hasMany(Carton::class);
    }

    /** @return HasMany<PackingList, $this> */
    public function packingLists(): HasMany
    {
        return $this->hasMany(PackingList::class);
    }

    /** @return HasMany<OrderLineSetup, $this> */
    public function lineSetups(): HasMany
    {
        return $this->hasMany(OrderLineSetup::class);
    }

    /** Neither closed nor cancelled. */
    public function isOpen(): bool
    {
        return ! $this->isLocked();
    }

    /** @return HasOne<PackingRule, $this> */
    public function packingRule(): HasOne
    {
        return $this->hasOne(PackingRule::class);
    }

    /** @return HasOne<OrderPlan, $this> */
    public function plan(): HasOne
    {
        return $this->hasOne(OrderPlan::class);
    }

    /** @return HasMany<Batch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class)->orderBy('number');
    }

    /** @return BelongsToMany<Certification, $this> */
    public function certifications(): BelongsToMany
    {
        return $this->belongsToMany(Certification::class);
    }
}
