<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LegacyCartMigration
{
    private ?array $tableColumns = null;

    private function columns(): array
    {
        if ($this->tableColumns === null) {
            $this->tableColumns = [];
            foreach (Schema::getTables(DB::getDriverName() === 'mysql' ? DB::getDatabaseName() : null) as $table) {
                $this->tableColumns[$table['name']] = Schema::getColumnListing($table['name']);
            }
        }

        return $this->tableColumns;
    }

    public function reason(object $order): ?string
    {
        if (! in_array($order->status, ['pending', 'expired'], true)) {
            return 'order_status';
        }
        if (! $order->user_id || ! DB::table('users')->where('id', $order->user_id)->exists()) {
            return 'unidentified_owner';
        }
        foreach (['fullname', 'phone', 'notes', 'payment_method', 'shipping_address', 'paid_at', 'reserved_at', 'stock_reserved_at'] as $field) {
            if (! empty($order->$field)) {
                return 'checkout_or_reservation';
            }
        }
        foreach (['stock_reserved', 'inventory_reserved', 'shipping_cost', 'discount_amount'] as $field) {
            if (! empty($order->$field)) {
                return 'reservation_or_financial_metadata';
            }
        }
        // Any historical payment attempt is enough to preserve an order, including failed attempts.
        if (DB::table('transactions')->where(function ($q) use ($order) {
            $q->where('payable_id', $order->id);
            if (in_array('order_id', $this->columns()['transactions'], true)) {
                $q->orWhere('order_id', $order->id);
            }
        })->exists()) {
            return 'transaction';
        }
        foreach (['shipments', 'payments', 'coupon_user', 'stock_reservations', 'inventory_reservations', 'reservations'] as $table) {
            if (in_array('order_id', $this->columns()[$table] ?? [], true) && DB::table($table)->where('order_id', $order->id)->exists()) {
                return $table;
            }
        }
        foreach ($this->columns() as $name => $columns) {
            if ($name !== 'order_items' && in_array('order_id', $columns, true) && DB::table($name)->where('order_id', $order->id)->exists()) {
                return 'linked_'.$name;
            }
        }
        if (isset($this->columns()['activity_log']) && DB::table('activity_log')->where('subject_id', $order->id)->where('subject_type', (new \App\Models\Order)->getMorphClass())->exists()) {
            return 'order_activity';
        }
        // Reservation in this application is the ready_to_pay/approval state and stock decrement.
        // Unknown reservation columns/tables require manual review, never an inferred stock release.
        foreach ((array) $order as $field => $value) {
            if (preg_match('/reserv|paid|payment|checkout|confirm/i', $field) && ! empty($value)) {
                return 'unknown_checkout_metadata';
            }
        }
        $sum = DB::table('order_items')->where('order_id', $order->id)->sum('total_price');
        if (bccomp((string) $sum, (string) $order->total_price, 2) !== 0 || bccomp((string) $sum, (string) $order->final_price, 2) !== 0) {
            return 'amount_mismatch';
        }

        return null;
    }

    public function snapshot(): array
    {
        $result = [];
        foreach (['orders', 'order_items', 'order_item_attribute_values', 'transactions', 'payments', 'shipments', 'product_variants', 'products'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $hash = hash_init('sha256');
            $columns = Schema::getColumnListing($table);
            $query = DB::table($table);
            foreach (in_array('id', $columns, true) ? ['id'] : $columns as $column) {
                $query->orderBy($column);
            }
            foreach ($query->cursor() as $row) {
                hash_update($hash, json_encode($row, JSON_THROW_ON_ERROR));
            }
            $result[$table] = ['count' => DB::table($table)->count(), 'sha256' => hash_final($hash)];
            foreach (['total_price', 'final_price', 'amount', 'quantity', 'stock'] as $column) {
                if (in_array($column, $columns, true)) {
                    $result[$table][$column] = (string) DB::table($table)->sum($column);
                }
            }
        }

        return $result;
    }

    public function run(bool $apply): array
    {
        return DB::transaction(function () use ($apply) {
            $before = $this->snapshot();
            $report = ['before' => $before, 'copied' => [], 'skipped' => [], 'target_before' => $this->targetTotals()];
            // Newest eligible cart becomes active. Older carts remain independently archived.
            foreach (DB::table('orders')->orderByDesc('id')->lockForUpdate()->get() as $order) {
                if (DB::table('carts')->where('legacy_order_id', $order->id)->exists()) {
                    continue;
                }
                if ($reason = $this->reason($order)) {
                    $report['skipped'][$order->id] = $reason;

                    continue;
                }
                $report['copied'][] = $order->id;
                if (! $apply) {
                    continue;
                }
                $active = $order->status === 'pending' && ! DB::table('carts')->where('active_user_id', $order->user_id)->exists();
                $cartId = DB::table('carts')->insertGetId([
                    'user_id' => $order->user_id, 'active_user_id' => $active ? $order->user_id : null,
                    'legacy_order_id' => $order->id, 'status' => $active ? 'active' : 'archived',
                    'total_price' => $order->total_price, 'final_price' => $order->final_price,
                    'created_at' => $order->created_at, 'updated_at' => $order->updated_at,
                ]);
                $sourceItems = DB::table('order_items')->where('order_id', $order->id)->get();
                foreach ($sourceItems as $item) {
                    $itemId = DB::table('cart_items')->insertGetId([
                        'cart_id' => $cartId, 'legacy_order_item_id' => $item->id,
                        'product_id' => $item->product_id, 'product_variant_id' => $item->product_variant_id,
                        'quantity' => $item->quantity, 'unit_price' => $item->unit_price, 'total_price' => $item->total_price,
                        'created_at' => $item->created_at, 'updated_at' => $item->updated_at,
                    ]);
                    foreach (DB::table('order_item_attribute_values')->where('order_item_id', $item->id)->get() as $pivot) {
                        DB::table('cart_item_attribute_values')->insert([
                            'cart_item_id' => $itemId, 'attribute_value_id' => $pivot->attribute_value_id,
                            'attribute_id' => $pivot->attribute_id, 'created_at' => $pivot->created_at ?? null, 'updated_at' => $pivot->updated_at ?? null,
                        ]);
                    }
                }
                $target = DB::table('cart_items')->where('cart_id', $cartId);
                if ($target->count() !== $sourceItems->count() || bccomp((string) $target->sum('total_price'), (string) $order->total_price, 2) !== 0 || (string) $target->sum('quantity') !== (string) $sourceItems->sum('quantity')) {
                    throw new \RuntimeException("Cart reconciliation failed: {$order->id}");
                }
                $sourceAttributeCount = DB::table('order_item_attribute_values')->whereIn('order_item_id', $sourceItems->pluck('id'))->count();
                $targetAttributeCount = DB::table('cart_item_attribute_values')->whereIn('cart_item_id', (clone $target)->pluck('id'))->count();
                if ($sourceAttributeCount !== $targetAttributeCount) {
                    throw new \RuntimeException("Attribute reconciliation failed: {$order->id}");
                }
            }
            $report['after'] = $this->snapshot();
            $report['target_after'] = $this->targetTotals();
            if ($before !== $report['after']) {
                throw new \RuntimeException('Original orders, payments or inventory changed. Rolling back.');
            }

            return $report;
        });
    }

    private function targetTotals(): array
    {
        return [
            'carts' => DB::table('carts')->count(), 'items' => DB::table('cart_items')->count(),
            'quantity' => (string) DB::table('cart_items')->sum('quantity'),
            'total_price' => (string) DB::table('cart_items')->sum('total_price'),
            'final_price' => (string) DB::table('carts')->sum('final_price'),
        ];
    }
}
