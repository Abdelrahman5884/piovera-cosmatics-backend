<?php

namespace App\Models;

use App\Domain\Enums\OrderStatus;
use App\Domain\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'delivery_confirmation_code',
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
        'additional_payments',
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
            'additional_payments' => 'array',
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

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public static function generateDeliveryConfirmationCode(): string
    {
        return str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Resolve the order's 6-digit delivery confirmation code.
     * Uses the persisted DB column when present, or a server-secret HMAC fallback
     * so deployments remain zero-downtime even before migrations run.
     */
    public function resolveDeliveryConfirmationCode(): string
    {
        $stored = trim((string) ($this->attributes['delivery_confirmation_code'] ?? ''));
        if ($stored !== '') {
            return $stored;
        }

        $secret = (string) config('app.key', 'piovera-delivery-code');
        $payload = strtoupper(trim((string) $this->order_code)).'|'.(string) ($this->id ?? '0');
        $hashHex = substr(hash_hmac('sha256', $payload, $secret), 0, 8);
        $num = (hexdec($hashHex) % 900000) + 100000;

        return str_pad((string) $num, 6, '0', STR_PAD_LEFT);
    }
}
