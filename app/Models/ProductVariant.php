<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'stock',
        'price',
        'transportation_unit',
        'sku',
        'is_active',
    ];

    protected $casts = [
        'stock' => 'integer',
        'price' => 'decimal:2',
        'transportation_unit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function getEffectiveTransportationUnitAttribute(): float
    {
        return (float) ($this->transportation_unit ?? $this->product?->transportation_unit ?? 0);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function attributes()
    {
        return $this->belongsToMany(Attribute::class, 'product_variant_attributes')
            ->withPivot('attribute_value_id')
            ->withTimestamps();
    }

    public function attributeValues()
    {
        return $this->belongsToMany(AttributeValue::class, 'product_variant_attributes')
            ->withPivot('attribute_id')
            ->withTimestamps();
    }
}
