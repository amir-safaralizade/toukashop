<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait BuildsCartSchema
{
    private function buildCartSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->boolean('is_guest')->default(false);
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->boolean('status')->default(true);
            $t->integer('stock')->default(10);
            $t->integer('transportation_unit')->default(0);
            $t->integer('price')->default(100);
            $t->timestamps();
        });
        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->integer('product_id');
            $t->integer('stock')->default(10);
            $t->boolean('is_active')->default(true);
            $t->integer('price')->default(100);
            $t->timestamps();
        });
        (require database_path('migrations/2026_12_01_040000_add_variant_transportation_unit.php'))->up();
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->integer('user_id')->nullable();
            $t->string('status');
            foreach (['total_price', 'discount_amount', 'final_price', 'shipping_cost'] as $c) {
                $t->integer($c)->default(0);
            }
            foreach (['fullname', 'phone', 'notes', 'payment_method', 'tracking_code', 'reserved_at'] as $c) {
                $t->string($c)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('media_files', function (Blueprint $t) {
            $t->id(); $t->morphs('fileable'); $t->string('group'); $t->string('path');
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->integer('order_id');
            $t->integer('product_id');
            $t->integer('product_variant_id');
            $t->integer('quantity');
            $t->integer('unit_price');
            $t->integer('total_price');
            $t->timestamps();
        });
        foreach (['order_item_attribute_values', 'product_variant_attributes'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->integer($table === 'order_item_attribute_values' ? 'order_item_id' : 'product_variant_id');
                $t->integer('attribute_value_id');
                $t->integer('attribute_id');
                $t->timestamps();
            });
        }
        Schema::create('attribute_values', function (Blueprint $t) {
            $t->id();
            $t->integer('attribute_id');
        });
        Schema::create('attributes', function (Blueprint $t) {
            $t->id();
        });
        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->integer('order_id');
            foreach (['status', 'shipping_provider', 'tracking_number', 'postal_code', 'shipping_address'] as $c) {
                $t->string($c)->nullable();
            }
            foreach (['shipping_province_id', 'shipping_city_id', 'shipping_cost'] as $c) {
                $t->integer($c)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('transactions', function (Blueprint $t) {
            $t->id();
            $t->integer('order_id')->nullable();
            $t->nullableMorphs('payable');
            $t->integer('amount')->default(0);
            foreach (['gateway', 'status', 'our_token', 'request_ip', 'Authority', 'paid_at', 'ref_id'] as $c) {
                $t->string($c)->nullable();
            } $t->timestamps();
        });
        foreach (['payments', 'coupon_user', 'stock_reservations'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->integer('order_id');
            });
        }
        (require database_path('migrations/2026_11_30_230000_create_carts_tables.php'))->up();
        (require database_path('migrations/2026_12_01_010000_add_checkout_receipt_fields.php'))->up();
        (require database_path('migrations/2026_12_01_030000_add_payment_review_fields.php'))->up();
        DB::table('users')->insert(['id' => 7]);
        DB::table('products')->insert(['id' => 1]);
        DB::table('product_variants')->insert(['id' => 1, 'product_id' => 1]);
    }

    private function legacyOrder(int $id, array $extra = []): void
    {
        DB::table('orders')->insert(array_merge([
            'id' => $id, 'user_id' => 7, 'status' => 'pending', 'tracking_code' => 'KEEP-'.$id,
            'total_price' => 200, 'final_price' => 200, 'created_at' => '2026-11-29 12:00:00', 'updated_at' => '2026-11-29 12:00:00',
        ], $extra));
        DB::table('order_items')->insert([
            'order_id' => $id, 'product_id' => 1, 'product_variant_id' => 1,
            'quantity' => 2, 'unit_price' => 100, 'total_price' => 200,
        ]);
    }
}
