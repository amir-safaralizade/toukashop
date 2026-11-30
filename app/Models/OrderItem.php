<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $casts = ['receipt_snapshot' => 'array'];

    public static function snapshotFor(ProductVariant $variant): array
    {
        $product = $variant->product;

        return [
            'name' => $product->name,
            'image_path' => $product->firstMedia('main_image')?->path,
            'attributes' => $variant->attributeValues->map(fn ($value) => [
                'label' => $value->attribute?->title ?? 'ویژگی',
                'value' => $value->display_value,
            ])->values()->all(),
        ];
    }

    public function receiptDetails(): array
    {
        return $this->receipt_snapshot ?? [
            'name' => $this->product?->name ?? 'محصول حذف‌شده',
            'image_path' => $this->product?->mediaFiles->firstWhere('group', 'main_image')?->path,
            'attributes' => $this->attributeValues->map(fn ($value) => [
                'label' => $value->attribute?->title ?? 'ویژگی',
                'value' => $value->display_value,
            ]),
        ];
    }

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id', // اضافه کردن ستون
        'quantity',
        'receipt_snapshot',
        'unit_price',
        'total_price',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withoutGlobalScope('active');
    }

    public function attributeValues()
    {
        return $this->belongsToMany(AttributeValue::class, 'order_item_attribute_values')
            ->withPivot('attribute_id')
            ->withTimestamps();
    }


    public function variant()
    {
        return $this->belongsTo(ProductVariant::class , 'product_variant_id');
    }
    public function getStatusFaAttribute()
    {
        return match ($this->status) {
            'pending' => 'در انتظار پرداخت',
            'paid' => 'پرداخت‌شده',
            'shipped' => 'ارسال‌شده',
            'completed' => 'تکمیل‌شده',
            'canceled' => 'لغوشده',
            default => 'نامشخص',
        };
    }
}
