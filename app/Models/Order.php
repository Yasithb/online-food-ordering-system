<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const PAYMENT_METHODS = ['Cash on Delivery'];

    public const PAYMENT_PENDING = 'Pending';

    public const PAYMENT_PAID = 'Paid';

    public const PAYMENT_CANCELLED = 'Cancelled';

    protected $fillable = [
        'order_number', 'user_id', 'total_amount', 'delivery_address', 'contact_phone',
        'payment_method', 'payment_status', 'order_status', 'order_date',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'order_date' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function status(): OrderStatus
    {
        return OrderStatus::from($this->order_status);
    }

    /** Orders that count towards sales figures (everything except cancelled). */
    public function scopeCountable(Builder $query): Builder
    {
        return $query->where('order_status', '!=', OrderStatus::Cancelled->value);
    }
}
