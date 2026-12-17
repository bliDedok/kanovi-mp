<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $fillable = ['code', 'name', 'category', 'price', 'is_available'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(MenuRecipe::class);
    }
}
