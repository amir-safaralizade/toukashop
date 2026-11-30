<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $guarded = ['id'];

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function order()
    {
        return $this->cart();
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withoutGlobalScope('active');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function attributeValues()
    {
        return $this->belongsToMany(AttributeValue::class, 'cart_item_attribute_values')
            ->withPivot('attribute_id')->withTimestamps();
    }

    protected static function booted(): void
    {
        static::deleting(fn ($item) => $item->attributeValues()->detach());
    }
}
