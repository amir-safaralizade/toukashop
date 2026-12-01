<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('carts')) Schema::create('carts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            // Only active carts occupy this unique key; history is retained.
            $t->unsignedBigInteger('active_user_id')->nullable()->unique();
            $t->unsignedBigInteger('legacy_order_id')->nullable()->unique();
            $t->unsignedBigInteger('checked_out_order_id')->nullable()->unique();
            $t->string('status', 191)->default('active')->index();
            foreach (['total_price', 'discount_amount', 'final_price', 'shipping_cost'] as $field) {
                $t->decimal($field, 18, 2)->default(0);
            }
            $t->unsignedBigInteger('coupon_id')->nullable();
            $t->timestamps();
        });
        if (!Schema::hasTable('cart_items')) Schema::create('cart_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('legacy_order_item_id')->nullable()->unique();
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('product_variant_id')->nullable()->index();
            $t->unsignedInteger('quantity');
            $t->decimal('unit_price', 18, 2);
            $t->decimal('total_price', 18, 2);
            $t->timestamps();
        });
        if (!Schema::hasTable('cart_item_attribute_values')) Schema::create('cart_item_attribute_values', function (Blueprint $t) {
            $t->foreignId('cart_item_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('attribute_value_id');
            $t->unsignedBigInteger('attribute_id');
            $t->timestamps();
            $t->unique(['cart_item_id', 'attribute_value_id'], 'cart_item_value_unique');
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('carts')->exists()) {
            throw new \RuntimeException('Cannot drop carts containing data. Restore a verified backup instead.');
        }
        Schema::dropIfExists('cart_item_attribute_values');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
