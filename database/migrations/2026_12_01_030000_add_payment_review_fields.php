<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $definitions = [
            'last_inquired_at' => fn ($t) => $t->timestamp('last_inquired_at')->nullable(),
            'review_state' => fn ($t) => $t->string('review_state', 32)->nullable(),
            'review_note' => fn ($t) => $t->string('review_note', 500)->nullable(),
            'review_user_id' => fn ($t) => $t->unsignedBigInteger('review_user_id')->nullable(),
            'reviewed_at' => fn ($t) => $t->timestamp('reviewed_at')->nullable(),
        ];
        foreach ($definitions as $column => $definition) {
            if (!Schema::hasColumn('transactions', $column)) Schema::table('transactions', $definition);
        }
        if (!Schema::hasIndex('transactions', 'transactions_inquiry_idx')) {
            if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql') {
                \Illuminate\Support\Facades\DB::statement('CREATE INDEX transactions_inquiry_idx ON transactions (status, gateway(191), last_inquired_at)');
            } else {
                Schema::table('transactions', fn ($t) => $t->index(['status', 'gateway', 'last_inquired_at'], 'transactions_inquiry_idx'));
            }
        }
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_inquiry_idx');
            $table->dropColumn(['last_inquired_at', 'review_state', 'review_note', 'review_user_id', 'reviewed_at']);
        });
    }
};
