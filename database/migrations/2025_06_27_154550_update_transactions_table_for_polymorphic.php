<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('transactions', 'payable_id')) {
            Schema::table('transactions', fn (Blueprint $t) => $t->unsignedBigInteger('payable_id')->nullable());
        }
        if (!Schema::hasColumn('transactions', 'payable_type')) {
            Schema::table('transactions', fn (Blueprint $t) => $t->string('payable_type', 191)->nullable());
        }
        // Preserve and copy the original order relationship instead of dropping it.
        if (Schema::hasColumn('transactions', 'order_id')) {
            DB::table('transactions')->whereNull('payable_id')->whereNotNull('order_id')->update([
                'payable_id' => DB::raw('order_id'), 'payable_type' => 'App\\Models\\Order',
            ]);
            Schema::table('transactions', fn (Blueprint $t) => $t->unsignedBigInteger('order_id')->nullable()->change());
        }
        $columns = ['payable_type', 'payable_id'];
        if (!collect(Schema::getIndexes('transactions'))->contains(fn ($index) => $index['columns'] === $columns)) {
            Schema::table('transactions', fn (Blueprint $t) => $t->index($columns));
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Payment relationships must not be discarded. Restore a backup to reverse this migration.');
    }
};
