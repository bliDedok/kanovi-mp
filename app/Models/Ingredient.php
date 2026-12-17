<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    protected $fillable = ['code', 'name', 'unit', 'current_stock', 'min_threshold'];

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:2',
            'min_threshold' => 'decimal:2',
        ];
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(MenuRecipe::class);
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(StockMutation::class);
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->min_threshold;
    }
}
