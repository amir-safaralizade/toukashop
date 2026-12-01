<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Some legacy installations imported these tables from SQL rather than migrations.
// Only missing tables/columns/indexes are added; existing records are retained.
return new class extends Migration {
    public function up(): void
    {
        $this->create('product_variants', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('product_id'); $t->integer('stock')->default(0);
            $t->boolean('is_active')->default(true); $t->string('sku')->nullable();
            $t->decimal('price', 18, 2)->nullable(); $t->timestamps();
        });
        $this->create('product_variant_attributes', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('product_variant_id');
            $t->unsignedBigInteger('attribute_id'); $t->unsignedBigInteger('attribute_value_id'); $t->timestamps();
            $t->unique(['product_variant_id', 'attribute_id', 'attribute_value_id'], 'product_variant_value_unique');
        });
        $this->create('provinces', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('slug', 191)->nullable(); $t->string('tel_prefix', 10)->nullable();
        });
        $this->create('cities', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('slug', 191)->nullable(); $t->unsignedBigInteger('province_id');
        });
        $this->create('tags', function (Blueprint $t) {
            $t->id(); $t->string('type')->default('public'); $t->string('name'); $t->string('slug', 191)->nullable(); $t->timestamps();
        });
        $this->create('tag_objects', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('tag_id'); $t->unsignedBigInteger('object_id'); $t->string('object_type', 120); $t->index(['object_type', 'object_id']); $t->timestamps();
        });
        $this->create('pages', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->string('name', 191)->nullable(); $t->timestamps();
        });
        $this->create('banners', function (Blueprint $t) {
            $t->id(); $t->string('title')->nullable(); $t->text('description')->nullable();
            $t->string('image'); $t->text('link')->nullable(); $t->timestamps();
        });
        $this->create('technical_details', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('product_id'); $t->string('title'); $t->text('value')->nullable(); $t->timestamps();
        });
        $this->create('visits', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('visitable_id'); $t->string('visitable_type', 120); $t->index(['visitable_type', 'visitable_id']); $t->ipAddress('ip_address')->nullable(); $t->text('user_agent')->nullable();
            $t->unsignedBigInteger('user_id')->nullable(); $t->timestamp('visited_at')->useCurrent(); $t->timestamps();
        });
        $this->create('home_product_sections', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->string('source_type')->default('latest');
            $t->unsignedBigInteger('category_id')->nullable(); $t->unsignedBigInteger('tag_id')->nullable();
            $t->text('product_ids')->nullable(); $t->unsignedTinyInteger('products_limit')->default(10);
            $t->integer('sort_order')->default(0); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        $this->create('sliders', function (Blueprint $t) {
            $t->id(); $t->string('title')->nullable(); $t->text('link')->nullable();
            $t->integer('sort_order')->default(0); $t->string('image')->nullable(); $t->timestamps();
        });

        $this->add('products', 'slug', fn ($t) => $t->string('slug', 191)->nullable());
        $this->add('products', 'transportation_unit', fn ($t) => $t->decimal('transportation_unit', 10, 2)->nullable());
        $this->add('categories', 'slug', fn ($t) => $t->string('slug', 191)->nullable());
        $this->add('categories', 'type', fn ($t) => $t->string('type')->default('product'));
        $this->add('attributes', 'title', fn ($t) => $t->string('title')->nullable());
        $this->add('product_variants', 'price', fn ($t) => $t->decimal('price', 18, 2)->nullable());
        $this->add('product_variants', 'is_active', fn ($t) => $t->boolean('is_active')->default(true));
        $this->add('order_items', 'product_variant_id', fn ($t) => $t->unsignedBigInteger('product_variant_id')->nullable());
        $this->add('posts', 'slug', fn ($t) => $t->string('slug', 191)->nullable());
        $this->add('posts', 'user_id', fn ($t) => $t->unsignedBigInteger('user_id')->nullable());
        $this->add('posts', 'category_id', fn ($t) => $t->unsignedBigInteger('category_id')->nullable());
        $this->add('posts', 'status', fn ($t) => $t->string('status')->default('draft'));
        $this->add('tag_objects', 'updated_at', fn ($t) => $t->timestamp('updated_at')->nullable());
        $this->add('sliders', 'title', fn ($t) => $t->string('title')->nullable());
        $this->add('sliders', 'link', fn ($t) => $t->text('link')->nullable());
        $this->add('sliders', 'sort_order', fn ($t) => $t->integer('sort_order')->default(0));
        $this->add('sliders', 'image', fn ($t) => $t->string('image')->nullable());

        foreach ([
            ['product_variants', ['product_id', 'is_active'], 'variants_product_active_index'],
            ['product_variant_attributes', ['attribute_value_id'], 'variant_value_lookup_index'],
            ['products', ['slug'], 'products_slug_index'],
            ['products', ['category_id', 'status'], 'products_category_status_index'],
            ['categories', ['slug'], 'categories_slug_index'],
            ['posts', ['slug'], 'posts_slug_index'],
            ['technical_details', ['product_id'], 'technical_product_index'],
            ['cities', ['province_id'], 'cities_province_index'],
            ['pages', ['name'], 'pages_name_index'],
            ['tags', ['slug'], 'tags_slug_index'],
            ['tag_objects', ['object_type', 'object_id'], 'tag_object_lookup_index'],
            ['home_product_sections', ['is_active', 'sort_order'], 'home_product_sections_active_sort_index'],
            ['home_product_sections', ['category_id'], 'home_product_sections_category_index'],
            ['home_product_sections', ['tag_id'], 'home_product_sections_tag_index'],
            ['visits', ['user_id'], 'visits_user_index'],
            ['visits', ['visited_at'], 'visits_date_index'],
        ] as [$table, $columns, $name]) {
            $this->index($table, $columns, $name);
        }
    }

    private function create(string $table, Closure $definition): void
    {
        if (!Schema::hasTable($table)) Schema::create($table, $definition);
    }

    private function add(string $table, string $column, Closure $definition): void
    {
        if (!Schema::hasColumn($table, $column)) Schema::table($table, $definition);
    }

    private function index(string $table, array $columns, string $name): void
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['columns'] === $columns) return;
        }
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql') {
            $parts = [];
            foreach ($columns as $column) {
                $type = Schema::getColumnType($table, $column, true);
                $parts[] = '`'.$column.'`'.(preg_match('/(?:var)?char\((\d+)\)/', $type, $m) && (int)$m[1] > 120 ? '(120)' : '');
            }
            \Illuminate\Support\Facades\DB::statement('CREATE INDEX `'.$name.'` ON `'.$table.'` ('.implode(', ', $parts).')');
        } else {
            Schema::table($table, fn ($t) => $t->index($columns, $name));
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Legacy schema reconciliation is additive. Restore a verified backup to reverse it.');
    }
};
