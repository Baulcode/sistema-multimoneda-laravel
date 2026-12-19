<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRate extends Model
{
    public const API = 'api';

    public const MANUAL = 'manual';

    protected $fillable = ['currency_id', 'rate', 'source', 'user_id', 'fetched_at'];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:10',
            'fetched_at' => 'datetime',
        ];
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isStale(): bool
    {
        return $this->fetched_at->lt(now()->subHours(config('monedas.horas_validez')));
    }
}
