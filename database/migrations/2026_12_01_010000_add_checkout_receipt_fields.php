<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('order_items', 'receipt_snapshot')) Schema::table('order_items', function (Blueprint $table) {
            $table->json('receipt_snapshot')->nullable();
        });
        if (!Schema::hasColumn('transactions', 'redirect_url')) Schema::table('transactions', function (Blueprint $table) {
            $table->text('redirect_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', fn (Blueprint $table) => $table->dropColumn('redirect_url'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('receipt_snapshot'));
    }
};
