<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('exclude_migrated_carts', function ($query) {
            if (\Illuminate\Support\Facades\Schema::hasTable('carts')) {
                $query->whereNotExists(function ($sub) {
                    $sub->selectRaw('1')->from('carts')->whereColumn('carts.legacy_order_id', 'orders.id');
                });
            }
        });
    }

    protected $fillable = [
        'user_id',
        'guest_token',
        'status',
        'total_price',
        'discount_amount',
        'final_price',
        'tracking_code',
        'fullname',
        'phone',
        'notes',
        'payment_method',
        'shipping_cost',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function transactions()
    {
        return $this->morphMany(Transaction::class, 'payable');
    }


    public function shipment()
    {
        return $this->hasOne(Shipment::class);
    }

    public const STATUSES = [
        'need_admin_approval' => 'در انتظار تأیید پرداخت',
        'pending' => 'در انتظار پرداخت',
        'ready_to_pay' => 'آماده پرداخت',
        'paid' => 'پرداخت‌شده',
        'shipped' => 'ارسال‌شده',
        'completed' => 'تکمیل‌شده',
        'canceled' => 'لغوشده',
        'expired' => 'منقضی‌شده',
    ];

    public function getStatusFaAttribute()
    {
        if ($this->payment_method === 'cod' && $this->status === 'ready_to_pay') {
            return 'آماده ارسال؛ پرداخت هنگام تحویل';
        }
        return self::STATUSES[$this->status] ?? 'نامشخص';
    }

    public function coupons()
    {
        return $this->belongsToMany(Coupon::class, 'coupon_user')
            ->withPivot('used_at')
            ->withTimestamps();
    }

    public function orderItems()
    {
        return $this->belongsToMany(OrderItem::class, 'order_item_attribute_values')
            ->withPivot('attribute_id')
            ->withTimestamps();
    }
}
