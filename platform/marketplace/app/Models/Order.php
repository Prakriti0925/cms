<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_PAYMENT_FAILED = 'payment_failed';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'order_number',
        'user_id',
        'status',
        'subtotal_cents',
        'total_cents',
        'currency',
        'registered_domains',
        'renews_at',
        'paid_at',
        'refunded_at',
        'revoked_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_cents' => 'integer',
            'total_cents' => 'integer',
            'registered_domains' => 'array',
            'renews_at' => 'datetime',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
            'revoked_at' => 'datetime',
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

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function isEntitledForDownload(): bool
    {
        return $this->status === self::STATUS_PAID && $this->revoked_at === null && $this->refunded_at === null;
    }
}
