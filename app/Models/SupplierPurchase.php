<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierPurchase extends Model
{
    public const STATUS_COMPLETED = 1;

    public const STATUS_PARTIAL_PAID = 2;

    public const STATUS_UNPAID = 3;

    protected $guarded = ['id'];

    protected $casts = [
        'purchase_at' => 'datetime',
        'received_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'credit_amount' => 'decimal:2',
        'status' => 'integer',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierPurchaseItem::class, 'purchase_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class, 'supplier_purchase_id');
    }

    public function isCompleted(): bool
    {
        return (int) $this->status === self::STATUS_COMPLETED;
    }

    public function isFullyReceived(): bool
    {
        return $this->items->every(fn (SupplierPurchaseItem $item) => $item->received_quantity >= $item->quantity);
    }

    public function statusLabel(): string
    {
        return match ((int) $this->status) {
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_PARTIAL_PAID => 'Partial paid',
            default => 'Unpaid / pending',
        };
    }
}
