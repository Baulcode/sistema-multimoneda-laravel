<?php

namespace App\Models;

use Brick\Money\Currency as BrickCurrency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Currency extends Model
{
    protected $fillable = [
        'code', 'name', 'symbol', 'decimals', 'decimal_separator', 'thousands_separator',
        'is_base', 'active', 'auto_update', 'position',
    ];

    protected function casts(): array
    {
        return [
            'decimals' => 'integer',
            'is_base' => 'boolean',
            'active' => 'boolean',
            'auto_update' => 'boolean',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    public function latestRate(): HasOne
    {
        return $this->hasOne(ExchangeRate::class)->latestOfMany('fetched_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true)->orderBy('position');
    }

    public static function base(): self
    {
        return static::where('code', config('monedas.base'))->firstOrFail();
    }

    /** Moneda de brick/money con los decimales configurados en la base de datos. */
    public function toBrick(): BrickCurrency
    {
        return new BrickCurrency($this->code, null, $this->name, $this->decimals);
    }
}
