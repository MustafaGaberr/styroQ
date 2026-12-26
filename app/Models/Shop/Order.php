<?php

namespace App\Models\Shop;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    public const FULFILLMENT_OPEN = 'open';
    public const FULFILLMENT_DELIVERED = 'delivered';
    public const FULFILLMENT_CANCELLED = 'cancelled';

    public const FULFILLMENT_STATUSES = [
        self::FULFILLMENT_OPEN,
        self::FULFILLMENT_DELIVERED,
        self::FULFILLMENT_CANCELLED,
    ];

    protected $table  = 'shop_orders';
    protected $guarded = [];
    protected $appends = ['total', 'payment_state', 'is_archived', 'can_reconcile', 'can_delete'];
    protected $hidden = ['mf_session', 'mf_invoice_url'];
    protected $casts = [
        'payment_shipping' => 'decimal:3',
        'payment_amount' => 'decimal:3',
        'archived_at' => 'datetime',
        'mf_verified_at' => 'datetime',
        'mf_invoice_expires_at' => 'datetime',
        'mf_invoice_started_at' => 'datetime',
    ];

    public function getTotalAttribute()
    {
        if ($this->payment_amount !== null) {
            return (float) $this->payment_amount;
        }

        $total = 0;
        foreach ($this->details as $detail) {
            $total += $detail->price * $detail->qty;
        }
        // dd($total);
        $total += $this->shipping_method?->cost ?? 0;
        return $total;
    }

    public function getPaymentStateAttribute(): string
    {
        if ((int) $this->status === 1) {
            return 'paid';
        }

        if (in_array((int) $this->status, [2, 3], true)
            && $this->payment_amount === null
            && $this->mf_invoice_id === null) {
            return 'legacy_unknown';
        }

        return match (strtolower(trim((string) $this->mf_last_status))) {
            'paid' => 'pending', // Never expose Paid unless verified `status === 1`.
            'failed' => 'failed',
            'expired' => 'expired',
            'canceled', 'cancelled' => 'cancelled',
            default => 'pending',
        };
    }

    public function getIsArchivedAttribute(): bool
    {
        return $this->archived_at !== null;
    }

    public function getCanReconcileAttribute(): bool
    {
        return ! empty($this->mf_invoice_id);
    }

    public function getCanDeleteAttribute(): bool
    {
        return $this->isEligibleForHardDelete();
    }

    public function isEligibleForHardDelete(): bool
    {
        if ((int) $this->status !== 0) {
            return false;
        }

        if ($this->mf_invoice_id === null && $this->mf_invoice_started_at === null) {
            return true;
        }

        if ($this->mf_invoice_id === null && $this->mf_invoice_started_at !== null) {
            return false;
        }

        $lastStatus = strtolower(trim((string) $this->mf_last_status));
        if (in_array($lastStatus, ['expired', 'canceled', 'cancelled'], true)) {
            return true;
        }

        return $lastStatus === 'failed'
            && $this->mf_invoice_expires_at !== null
            && now()->greaterThanOrEqualTo($this->mf_invoice_expires_at);
    }

    public function isPayableState(): bool
    {
        $fulfillment = $this->fulfillment_status ?? self::FULFILLMENT_OPEN;

        return (int) $this->status === 0
            && $fulfillment === self::FULFILLMENT_OPEN
            && $this->archived_at === null;
    }

    public function isGatewayInvoiceTerminal(): bool
    {
        return in_array(strtolower(trim((string) $this->mf_last_status)), ['expired', 'canceled', 'cancelled'], true);
    }

    public function details()
    {
        return $this->hasMany(OrderDetail::class,'order_id');
    }
    public function shipping_method()
    {
        return $this->belongsTo(ShippingMethod::class,'shipping_method_id');
    }
    public function country()
    {
        return $this->belongsTo(Country::class,'country_id');
    }
    public function user()
    {
        return $this->belongsTo(User::class,'user_id');
    }
}