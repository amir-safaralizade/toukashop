<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->timestamp('last_inquired_at')->nullable();
            $table->string('review_state', 32)->nullable();
            $table->string('review_note', 500)->nullable();
            $table->unsignedBigInteger('review_user_id')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->index(['status', 'gateway', 'last_inquired_at'], 'transactions_inquiry_idx');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_inquiry_idx');
            $table->dropColumn(['last_inquired_at', 'review_state', 'review_note', 'review_user_id', 'reviewed_at']);
        });
    }
};
