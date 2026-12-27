<?php

namespace App\Models;

use App\Domain\Enums\OrderStatus;
use App\Domain\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'status',
        'rejection_reason',
        'stock_deducted',
        'customer_name',
        'customer_phone',
        'customer_backup_phone',
        'shipping_zone_id',
        'governorate',
        'city',
        'address',
        'notes',
        'subtotal',
        'discount',
        'coupon_id',
        'coupon_code',
        'shipping_fee',
        'total',
        'payment_method',
        'payment_sender_identifier',
        'payment_receipt_path',
        'payment_receipt_name',
        'approved_at',
        'shipped_at',
        'delivered_at',
        'delivery_rating',
        'delivery_note',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'stock_deducted' => 'boolean',
            'subtotal' => 'float',
            'discount' => 'float',
            'shipping_fee' => 'float',
            'total' => 'float',
            'approved_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'delivery_rating' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
