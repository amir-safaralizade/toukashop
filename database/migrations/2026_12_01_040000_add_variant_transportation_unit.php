<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('product_variants', 'transportation_unit')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->decimal('transportation_unit', 10, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_variants', 'transportation_unit')) {
            Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('transportation_unit'));
        }
    }
};
