<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $columns = [
            'properties' => [
                'type' => fn ($t) => $t->string('type', 50)->default('text'),
                'title' => fn ($t) => $t->string('title')->nullable(),
                'title_fa' => fn ($t) => $t->string('title_fa')->nullable(),
                'value' => fn ($t) => $t->text('value')->nullable(),
            ],
            'attribute_values' => ['label' => fn ($t) => $t->string('label')->nullable()],
            'coupon_user' => [
                'created_at' => fn ($t) => $t->timestamp('created_at')->nullable(),
                'updated_at' => fn ($t) => $t->timestamp('updated_at')->nullable(),
            ],
            'verification_codes' => [
                'attempts' => fn ($t) => $t->unsignedInteger('attempts')->default(0),
            ],
        ];
        foreach ($columns as $table => $definitions) {
            foreach ($definitions as $column => $definition) {
                if (!Schema::hasColumn($table, $column)) Schema::table($table, $definition);
            }
        }

        // Guest tokens include a UUID plus a suffix; 36 characters is insufficient.
        if (str_contains(Schema::getColumnType('users', 'guest_token', true), '(36)')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('guest_token', 191)->nullable()->change());
        }
        // Payment references are identifiers, not amounts. Preserve their exact digits.
        if (!str_contains(Schema::getColumnType('transactions', 'our_token', true), 'char')) {
            Schema::table('transactions', fn (Blueprint $t) => $t->string('our_token', 255)->nullable()->change());
        }
        if (!str_contains(Schema::getColumnType('orders', 'notes', true), 'text')) {
            Schema::table('orders', fn (Blueprint $t) => $t->text('notes')->nullable()->change());
        }

        foreach ([
            ['transactions', ['our_token'], 'transactions_our_token_index'],
            ['users', ['phone', 'is_guest'], 'users_phone_guest_index'],
            ['orders', ['tracking_code'], 'orders_tracking_code_index'],
            ['orders', ['payment_method', 'status'], 'orders_payment_status_index'],
            ['verification_codes', ['phone', 'channel', 'verified', 'id'], 'verification_codes_lookup_index'],
            ['verification_codes', ['expires_at'], 'verification_codes_expires_at_index'],
        ] as [$table, $fields, $name]) {
            if (!collect(Schema::getIndexes($table))->contains(fn ($index) => $index['columns'] === $fields)) {
                if ($table === 'transactions' && \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql') {
                    \Illuminate\Support\Facades\DB::statement('CREATE INDEX transactions_our_token_index ON transactions (our_token(191))');
                } elseif (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql') {
                    $parts = array_map(fn ($field) => '`'.$field.'`'.(str_contains(Schema::getColumnType($table, $field, true), 'char') ? '(100)' : ''), $fields);
                    \Illuminate\Support\Facades\DB::statement('CREATE INDEX `'.$name.'` ON `'.$table.'` ('.implode(', ', $parts).')');
                } else {
                    Schema::table($table, fn ($t) => $t->index($fields, $name));
                }
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Runtime schema repair preserves legacy data. Restore a verified backup to reverse it.');
    }
};
