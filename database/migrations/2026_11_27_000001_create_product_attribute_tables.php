<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const array SIZE_ORDER = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '2XL', '3XL'];

    public function up(): void
    {
        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('slug', 80)->index();
            $table->string('type', 10)->default('button');
            $table->boolean('is_filterable')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_attribute_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('slug', 80);
            $table->string('color_hex', 7)->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['product_attribute_id', 'slug'], 'attribute_value_slug_unique');
        });

        Schema::create('attribute_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_attribute_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_variation')->default(true);
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unique(['product_id', 'product_attribute_id']);
        });

        Schema::create('attribute_value_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_attribute_value_id')->constrained()->cascadeOnDelete();
            $table->unique(['product_id', 'product_attribute_value_id'], 'attribute_value_product_unique');
        });

        Schema::create('attribute_value_variant', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_attribute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_attribute_value_id')->constrained()->cascadeOnDelete();
            $table->unique(['product_variant_id', 'product_attribute_id'], 'variant_attribute_unique');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('type', 10)->default('simple')->after('category_id');
            $table->unsignedInteger('min_price')->default(0)->after('sale_price');
            $table->unsignedInteger('max_price')->default(0)->after('min_price');
            $table->unsignedInteger('regular_price')->default(0)->after('max_price');
            $table->unsignedTinyInteger('discount_percent')->default(0)->after('regular_price');
            $table->index('min_price');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->index('product_id');
            $table->foreignId('product_image_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('price')->nullable()->after('sku');
            $table->unsignedInteger('sale_price')->nullable()->after('price');
            $table->boolean('manage_stock')->default(true)->after('sale_price');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('weight')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->index('cart_id');
            $table->json('options')->nullable();
            $table->string('options_key', 32)->default('');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique(['cart_id', 'product_variant_id']);
            $table->unique(['cart_id', 'product_variant_id', 'options_key'], 'cart_line_unique');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->json('options')->nullable()->after('sku');
        });

        $this->moveExistingData();

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'size', 'color']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn(['size', 'color', 'color_hex']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['size', 'color']);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('size', 30)->default('');
            $table->string('color', 50)->default('');
        });

        DB::table('order_items')->whereNotNull('options')->orderBy('id')->each(function (object $item): void {
            $options = collect(json_decode($item->options, true))->pluck('value', 'name');
            DB::table('order_items')->where('id', $item->id)->update(['size' => $options['Size'] ?? '', 'color' => $options['Color'] ?? '']);
        });

        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('options'));

        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('size', 30)->default('One size');
            $table->string('color', 50)->default('');
            $table->string('color_hex', 7)->default('#1F2937');
        });

        DB::table('attribute_value_variant')
            ->join('product_attribute_values', 'product_attribute_values.id', '=', 'attribute_value_variant.product_attribute_value_id')
            ->join('product_attributes', 'product_attributes.id', '=', 'attribute_value_variant.product_attribute_id')
            ->select('attribute_value_variant.product_variant_id', 'product_attributes.slug', 'product_attribute_values.name', 'product_attribute_values.color_hex')
            ->orderBy('attribute_value_variant.id')
            ->get()
            ->each(function (object $row): void {
                $changes = match ($row->slug) {
                    'size' => ['size' => $row->name],
                    'color' => ['color' => $row->name, 'color_hex' => $row->color_hex ?? '#1F2937'],
                    default => [],
                };

                if ($changes !== []) {
                    DB::table('product_variants')->where('id', $row->product_variant_id)->update($changes);
                }
            });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_line_unique');
        });

        DB::table('cart_items')->delete();

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn(['options', 'options_key']);
            $table->unique(['cart_id', 'product_variant_id']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_image_id');
            $table->dropColumn(['price', 'sale_price', 'manage_stock', 'is_active', 'is_default', 'description', 'weight', 'sort_order']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['min_price']);
            $table->dropColumn(['type', 'min_price', 'max_price', 'regular_price', 'discount_percent']);
        });

        foreach (['attribute_value_variant', 'attribute_value_product', 'attribute_product', 'product_attribute_values', 'product_attributes'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /** Turn the old size and color columns into attributes, keeping every variant, cart and order. */
    private function moveExistingData(): void
    {
        DB::table('products')->update([
            'min_price' => DB::raw('CASE WHEN sale_price IS NOT NULL AND sale_price < price THEN sale_price ELSE price END'),
            'max_price' => DB::raw('CASE WHEN sale_price IS NOT NULL AND sale_price < price THEN sale_price ELSE price END'),
            'regular_price' => DB::raw('price'),
        ]);

        foreach (DB::table('products')->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')->get(['id', 'price', 'sale_price']) as $product) {
            DB::table('products')->where('id', $product->id)->update(['discount_percent' => (int) round((1 - $product->sale_price / $product->price) * 100)]);
        }

        DB::table('order_items')->orderBy('id')->each(function (object $item): void {
            DB::table('order_items')->where('id', $item->id)->update(['options' => json_encode([
                ['name' => 'Size', 'value' => $item->size],
                ['name' => 'Color', 'value' => $item->color],
            ], JSON_UNESCAPED_UNICODE)]);
        });

        $variants = DB::table('product_variants')->orderBy('id')->get();

        $now = ['created_at' => now(), 'updated_at' => now()];
        $colorId = DB::table('product_attributes')->insertGetId(['name' => 'Color', 'slug' => 'color', 'type' => 'color', 'sort_order' => 2, ...$now]);
        $sizeId = DB::table('product_attributes')->insertGetId(['name' => 'Size', 'slug' => 'size', 'type' => 'button', 'sort_order' => 1, ...$now]);
        $valueIds = [];

        $sizes = $variants->pluck('size')->unique()->reject(fn (string $size): bool => $size === 'One size')
            ->sortBy(fn (string $size): string => sprintf('%02d-%s', ($index = array_search($size, self::SIZE_ORDER, true)) === false ? 50 : $index, $size))->values();

        foreach ($sizes as $order => $size) {
            $valueIds['size'][$size] = DB::table('product_attribute_values')->insertGetId(['product_attribute_id' => $sizeId, 'name' => $size, 'slug' => Str::slug($size) ?: 'size-'.$order, 'sort_order' => $order, ...$now]);
        }

        foreach ($variants->pluck('color_hex', 'color')->sortKeys() as $color => $hex) {
            $valueIds['color'][$color] = DB::table('product_attribute_values')->insertGetId(['product_attribute_id' => $colorId, 'name' => $color, 'slug' => Str::slug($color) ?: 'color-'.count($valueIds['color'] ?? []), 'color_hex' => $hex, 'sort_order' => count($valueIds['color'] ?? []), ...$now]);
        }

        foreach ($variants->groupBy('product_id') as $productId => $group) {
            $isVariable = $group->count() > 1;
            $chosen = [
                $sizeId => $group->pluck('size')->unique()->map(fn (string $size): ?int => $valueIds['size'][$size] ?? null)->filter(),
                $colorId => $group->pluck('color')->unique()->map(fn (string $color): ?int => $valueIds['color'][$color] ?? null)->filter(),
            ];
            DB::table('products')->where('id', $productId)->update(['type' => $isVariable ? 'variable' : 'simple']);

            foreach ($chosen as $attributeId => $ids) {
                if ($ids->isEmpty()) {
                    continue;
                }

                DB::table('attribute_product')->insert(['product_id' => $productId, 'product_attribute_id' => $attributeId, 'is_variation' => $isVariable, 'is_visible' => true, 'sort_order' => $attributeId === $sizeId ? 0 : 1]);

                foreach ($ids as $valueId) {
                    DB::table('attribute_value_product')->insert(['product_id' => $productId, 'product_attribute_value_id' => $valueId]);
                }
            }

            if (! $isVariable) {
                continue;
            }

            foreach ($group->values() as $order => $variant) {
                DB::table('product_variants')->where('id', $variant->id)->update(['sort_order' => $order]);

                foreach ([[$sizeId, $valueIds['size'][$variant->size] ?? null], [$colorId, $valueIds['color'][$variant->color] ?? null]] as [$attributeId, $valueId]) {
                    if ($valueId !== null) {
                        DB::table('attribute_value_variant')->insert(['product_variant_id' => $variant->id, 'product_attribute_id' => $attributeId, 'product_attribute_value_id' => $valueId]);
                    }
                }
            }
        }

        $names = $variants->keyBy('id');

        DB::table('cart_items')->orderBy('id')->each(function (object $item) use ($names): void {
            $variant = $names[$item->product_variant_id];
            DB::table('cart_items')->where('id', $item->id)->update(['options' => json_encode([['name' => 'Size', 'value' => $variant->size], ['name' => 'Color', 'value' => $variant->color]], JSON_UNESCAPED_UNICODE)]);
        });
    }
};
