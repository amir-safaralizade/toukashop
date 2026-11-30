<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $guarded = ['id'];

    public function items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusFaAttribute(): string
    {
        return match ($this->status) {
            'active' => 'سبد فعال', 'checked_out' => 'ثبت سفارش شده', default => 'بایگانی شده',
        };
    }
}
