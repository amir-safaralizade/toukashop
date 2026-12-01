<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $definitions = [
            'postal_code' => fn ($t) => $t->string('postal_code', 20)->nullable(),
            'shipping_province_id' => fn ($t) => $t->unsignedBigInteger('shipping_province_id')->nullable(),
            'shipping_city_id' => fn ($t) => $t->unsignedBigInteger('shipping_city_id')->nullable(),
            'shipping_address' => fn ($t) => $t->string('shipping_address', 1000)->nullable(),
            'shipping_cost' => fn ($t) => $t->decimal('shipping_cost', 18, 2)->nullable(),
        ];
        foreach ($definitions as $column => $definition) {
            if (!Schema::hasColumn('shipments', $column)) Schema::table('shipments', $definition);
        }
        $hasUniqueOrder = collect(Schema::getIndexes('shipments'))->contains(
            fn ($index) => $index['unique'] && $index['columns'] === ['order_id']
        );
        if (!$hasUniqueOrder) {
            Schema::table('shipments', fn ($t) => $t->unique('order_id'));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Shipment reconciliation preserves legacy data; restore a backup to reverse it.');
    }
};
