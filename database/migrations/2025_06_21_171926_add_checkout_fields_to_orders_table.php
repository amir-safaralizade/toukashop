<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['fullname', 'phone', 'notes', 'payment_method'] as $column) {
            if (!Schema::hasColumn('orders', $column)) {
                Schema::table('orders', fn (Blueprint $table) => $table->string($column)->nullable());
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            //
        });
    }
};
