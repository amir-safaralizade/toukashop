<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Services\LegacyCartMigration;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsCartSchema;
use Tests\TestCase;

class LegacyCartMigrationTest extends TestCase
{
    use BuildsCartSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildCartSchema();
    }

    public function test_audit_and_copy_preserve_orders_transactions_and_stock_and_are_idempotent(): void
    {
        foreach (range(1, 13) as $id) {
            $this->legacyOrder($id);
        }
        DB::table('transactions')->insert(['payable_id' => 1, 'payable_type' => Order::class, 'status' => 'failed', 'amount' => 200]);
        DB::table('transactions')->insert(['order_id' => 2, 'status' => 'pending', 'amount' => 200]);
        DB::table('shipments')->insert(['order_id' => 3]);
        DB::table('payments')->insert(['order_id' => 4]);
        DB::table('coupon_user')->insert(['order_id' => 5]);
        DB::table('stock_reservations')->insert(['order_id' => 6]);
        DB::table('orders')->where('id', 7)->update(['payment_method' => 'card']);
        DB::table('orders')->where('id', 8)->update(['reserved_at' => '2026-11-29']);
        DB::table('orders')->where('id', 9)->update(['status' => 'ready_to_pay']);
        DB::table('orders')->where('id', 10)->update(['final_price' => 999]);
        DB::table('orders')->where('id', 11)->update(['status' => 'paid']);
        DB::table('order_item_attribute_values')->insert(['order_item_id' => 13, 'attribute_value_id' => 5, 'attribute_id' => 2]);
        $service = app(LegacyCartMigration::class);
        $audit = $service->run(false);
        $this->assertSame([13, 12], $audit['copied']);
        $this->assertSame(0, Cart::count());
        $result = $service->run(true);
        $this->assertSame($result['before'], $result['after']);
        $this->assertSame(13, DB::table('orders')->count());
        $this->assertSame(11, Order::count());
        $this->assertSame('KEEP-11', Order::findOrFail(11)->tracking_code);
        $this->assertSame(13, (int) Cart::where('active_user_id', 7)->sole()->legacy_order_id);
        $this->assertSame('archived', Cart::where('legacy_order_id', 12)->sole()->status);
        $this->assertSame(1, DB::table('cart_item_attribute_values')->count());
        $this->assertSame('400', (string) DB::table('cart_items')->sum('total_price'));
        $this->assertSame([], $service->run(true)['copied']);
        $this->assertSame(2, Cart::count());
        $this->assertSame(10, (int) DB::table('product_variants')->value('stock'));
    }

    public function test_copy_failure_rolls_back_every_cart_and_keeps_source_rows(): void
    {
        $this->legacyOrder(1);
        $this->legacyOrder(2);
        // A corrupt duplicate attribute cannot be silently lost by the transfer.
        foreach ([1, 2] as $n) {
            DB::table('order_item_attribute_values')->insert(['order_item_id' => 1, 'attribute_value_id' => 5, 'attribute_id' => 2]);
        }
        $service = app(LegacyCartMigration::class);
        $before = $service->snapshot();
        try {
            $service->run(true);
            $this->fail('Expected unique constraint failure');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame(0, Cart::count());
        }
        $this->assertSame($before, $service->snapshot());
    }

    public function test_command_creates_a_complete_backup_before_copying_and_saves_reconciliation(): void
    {
        $this->legacyOrder(1);
        $maintenance = \Mockery::mock(\Illuminate\Contracts\Foundation\MaintenanceMode::class);
        $maintenance->shouldReceive('active')->andReturn(true);
        $this->app->instance(\Illuminate\Contracts\Foundation\MaintenanceMode::class, $maintenance);
        $root = sys_get_temp_dir().'/touka-cart-test-'.bin2hex(random_bytes(5));
        mkdir($root.'/panel/storage/framework', 0700, true);
        file_put_contents($root.'/panel/storage/framework/down', '{}');
        $this->app->useStoragePath($root.'/storefront');
        $this->artisan('carts:migrate-legacy', ['--apply' => true, '--panel-path' => $root.'/panel'])->assertSuccessful();
        $backups = glob($root.'/storefront/app/private/cart-migration/*/database.jsonl');
        $this->assertCount(1, $backups);
        $file = $backups[0];
        $this->assertSame(file_get_contents(dirname($file).'/database.sha256'), hash_file('sha256', $file));
        $rows = array_map(fn ($line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR), file($file, FILE_IGNORE_NEW_LINES));
        $this->assertCount(1, array_filter($rows, fn ($row) => $row['table'] === 'orders' && isset($row['row'])));
        $this->assertCount(0, array_filter($rows, fn ($row) => $row['table'] === 'carts' && isset($row['row'])));
        $report = json_decode(file_get_contents(dirname($file).'/report.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($report['before'], $report['after']);
        $this->assertSame(1, $report['target_after']['carts']);
    }
}
