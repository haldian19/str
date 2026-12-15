<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'source', 'customer_name', 'customer_phone', 'customer_address', 'subtotal', 'tax',
    'tax_rate', 'total', 'payment_method', 'cash_paid', 'change_amount',
    'status', 'payment_proof_path', 'note', 'cashier_name', 'verified_by',
    'paid_at', 'verified_at',
])]
class Order extends Model
{
    public const STATUS_PENDING = 'pending_verification';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAID_STATUSES = [self::STATUS_PROCESSING, self::STATUS_COMPLETED];

    protected $appends = ['proof_url'];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->whereIn('status', self::PAID_STATUSES);
    }

    public function scopeIncoming(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_PROCESSING]);
    }

    protected function proofUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->payment_proof_path
                ? route('orders.proof', $this->getKey())
                : null
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'tax' => 'integer',
            'tax_rate' => 'float',
            'total' => 'integer',
            'cash_paid' => 'integer',
            'change_amount' => 'integer',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
