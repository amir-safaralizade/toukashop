<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'guest_token')) return;
        foreach (Schema::getIndexes('orders') as $index) {
            if ($index['columns'] === ['guest_token']) {
                Schema::table('orders', fn ($table) => $table->dropIndex($index['name']));
            }
        }
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('guest_token');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('guest_token')->nullable()->index();
        });
    }
};
