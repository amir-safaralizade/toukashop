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
        foreach (['our_token', 'Authority', 'request_ip', 'verify_ip', 'card_pan', 'card_hash', 'fee_type'] as $column) {
            if (!Schema::hasColumn('transactions', $column)) {
                Schema::table('transactions', fn ($t) => $t->string($column)->nullable());
            }
        }
        if (!Schema::hasColumn('transactions', 'fee')) {
            Schema::table('transactions', fn ($t) => $t->unsignedBigInteger('fee')->nullable());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'our_token',
                'Authority',
                'request_ip',
                'verify_ip',
                'card_pan',
                'card_hash',
                'fee_type',
                'fee',
            ]);
        });
    }
};
