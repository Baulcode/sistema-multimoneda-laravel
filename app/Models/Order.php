<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'number', 'user_id', 'customer_name', 'customer_email', 'base_currency', 'currency',
        'exchange_rate', 'exchange_rate_source', 'total_base', 'total', 'status',
    ];

    protected function casts(): array
    {
        return [
            'exchange_rate' => 'decimal:10',
            'total_base' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currencyModel(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency', 'code');
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }
}
