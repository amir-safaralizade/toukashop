<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SharedSchemaMigrationTest extends TestCase
{
    public function test_clean_install_contains_runtime_schema_and_is_repeatable(): void
    {
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $count = DB::table('migrations')->count();
        foreach (['product_variants', 'product_variant_attributes', 'carts', 'cart_items', 'pages', 'tags', 'visits', 'home_product_sections'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        $this->assertTrue(Schema::hasColumns('product_variants', ['price', 'transportation_unit']));
        $this->assertTrue(Schema::hasColumns('properties', ['type', 'title', 'title_fa', 'value']));
        $this->assertTrue(Schema::hasColumns('transactions', ['payable_id', 'payable_type', 'review_state', 'redirect_url']));
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->assertSame($count, DB::table('migrations')->count());
        (new \Database\Seeders\StorefrontPagesSeeder)->run();
        (new \Database\Seeders\StorefrontPagesSeeder)->run();
        $this->assertSame(7, DB::table('pages')->count());
    }

    public function test_legacy_payment_relationship_is_copied_without_removing_original_data(): void
    {
        Schema::create('transactions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('order_id'); $t->unsignedBigInteger('amount');
        });
        DB::table('transactions')->insert(['order_id' => 42, 'amount' => 150000]);
        $migration = require database_path('migrations/2025_06_27_154550_update_transactions_table_for_polymorphic.php');
        $migration->up();
        $migration->up();
        $row = DB::table('transactions')->sole();
        $this->assertEquals(42, $row->order_id);
        $this->assertEquals(42, $row->payable_id);
        $this->assertSame('App\\Models\\Order', $row->payable_type);
        $this->assertEquals(150000, $row->amount);
        DB::table('transactions')->insert(['payable_id' => 43, 'payable_type' => 'App\\Models\\Order', 'amount' => 100]);
        $this->assertSame(2, DB::table('transactions')->count());
    }

    public function test_partly_imported_payment_columns_are_completed_without_duplicate_column_errors(): void
    {
        Schema::create('order_items', function (Blueprint $t) { $t->id(); $t->json('receipt_snapshot')->nullable(); });
        Schema::create('transactions', function (Blueprint $t) {
            $t->id(); $t->string('status'); $t->string('gateway'); $t->integer('amount');
            $t->text('redirect_url')->nullable(); $t->timestamp('last_inquired_at')->nullable();
        });
        DB::table('transactions')->insert(['status' => 'success', 'gateway' => 'zibal', 'amount' => 1200]);
        foreach (['2026_12_01_010000_add_checkout_receipt_fields.php', '2026_12_01_030000_add_payment_review_fields.php'] as $file) {
            $migration = require database_path('migrations/'.$file);
            $migration->up(); $migration->up();
        }
        $this->assertTrue(Schema::hasColumn('transactions', 'reviewed_at'));
        $this->assertEquals(1200, DB::table('transactions')->sole()->amount);
    }
}
