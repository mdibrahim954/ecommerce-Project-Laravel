<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::Products) ?? false;
    }

    /** Attributes and variations arrive as JSON so large products stay within PHP's form field limit. */
    protected function prepareForValidation(): void
    {
        foreach (['attribute_rows', 'variant_rows', 'simple'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => json_decode($this->input($field), true) ?? []]);
            }
        }

        $blankToNull = fn (mixed $value): mixed => $value === '' ? null : $value;

        $this->merge(['variant_rows' => collect((array) $this->input('variant_rows'))
            ->filter(fn (mixed $row): bool => is_array($row))
            ->map(fn (array $row): array => array_map($blankToNull, $row))
            ->values()
            ->all()]);

        if (is_array($this->input('simple'))) {
            $this->merge(['simple' => array_map($blankToNull, $this->input('simple'))]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $product = $this->route('product');
        $isVariable = $this->input('type') === 'variable';

        return [
            'category_id' => ['required', 'exists:categories,id'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'approval' => ['nullable', Rule::in(['approved', 'pending', 'rejected'])],
            'type' => ['required', Rule::in(array_keys(Product::TYPES))],
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'image_alt' => ['nullable', 'array'],
            'image_alt.*' => ['nullable', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products')->ignore($product?->id)],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'fabric' => ['nullable', 'string', 'max:255'],
            'care' => ['nullable', 'string', 'max:2000'],
            'size_chart' => ['nullable', 'string', 'max:3000'],
            'price' => ['required', 'integer', 'min:1', 'max:10000000'],
            'sale_price' => ['nullable', 'integer', 'min:1', 'lt:price'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_order' => ['nullable', 'array'],
            'image_order.*' => ['integer', 'min:0', 'max:999'],

            'simple' => ['nullable', 'array'],
            'simple.manage_stock' => ['boolean'],
            'simple.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'simple.stock_was' => ['nullable', 'integer'],
            'simple.weight' => ['nullable', 'integer', 'min:0', 'max:1000000'],

            'attribute_rows' => ['nullable', 'array', 'max:12'],
            'attribute_rows.*.key' => ['required', 'string', 'max:40', 'distinct'],
            'attribute_rows.*.id' => ['nullable', 'integer'],
            'attribute_rows.*.name' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'attribute_rows.*.type' => ['nullable', Rule::in(array_keys(ProductAttribute::TYPES))],
            'attribute_rows.*.values' => ['required', 'array', 'min:1', 'max:100'],
            'attribute_rows.*.values.*' => ['required', 'string', 'max:60'],
            'attribute_rows.*.is_variation' => ['boolean'],
            'attribute_rows.*.is_visible' => ['boolean'],

            'variant_rows' => [Rule::requiredIf($isVariable), 'array', 'max:200'],
            'variant_rows.*.key' => ['required', 'string', 'max:40'],
            'variant_rows.*.id' => ['nullable', 'integer'],
            'variant_rows.*.options' => ['nullable', 'array'],
            'variant_rows.*.options.*' => ['nullable', 'string', 'max:60'],
            'variant_rows.*.sku' => ['nullable', 'string', 'max:80'],
            'variant_rows.*.price' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'variant_rows.*.sale_price' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'variant_rows.*.manage_stock' => ['boolean'],
            'variant_rows.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variant_rows.*.stock_was' => ['nullable', 'integer'],
            'variant_rows.*.is_active' => ['boolean'],
            'variant_rows.*.is_default' => ['boolean'],
            'variant_rows.*.image_id' => ['nullable', 'integer'],
            'variant_rows.*.description' => ['nullable', 'string', 'max:500'],
            'variant_rows.*.weight' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variant_images' => ['nullable', 'array'],
            'variant_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sale_price.lt' => 'The sale price must be lower than the regular price.',
            'variant_rows.required' => 'A variable product needs at least one variation. Open Variations and create them.',
            'variant_rows.max' => 'A product can have up to 200 variations.',
            'attribute_rows.*.values.required' => 'Give every attribute at least one value.',
            'attribute_rows.*.name.required' => 'Give every attribute a name.',
            'attribute_rows.*.name.distinct' => 'Each attribute can be added only once.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'variant_rows.*.price' => 'variation price',
            'variant_rows.*.sale_price' => 'variation sale price',
            'variant_rows.*.stock' => 'variation stock',
            'variant_rows.*.sku' => 'variation SKU',
            'variant_images.*' => 'variation photo',
            'simple.stock' => 'stock',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('type') !== 'variable' || $validator->errors()->isNotEmpty()) {
                return;
            }

            $attributes = collect($this->input('attribute_rows', []))->filter(fn (array $row): bool => (bool) ($row['is_variation'] ?? false))->keyBy('key');
            $rows = collect($this->input('variant_rows', []));

            if ($attributes->isEmpty()) {
                $validator->errors()->add('attribute_rows', 'Mark at least one attribute as “Used for variations”.');

                return;
            }

            $this->checkOptions($validator, $attributes, $rows);
            $this->checkPrices($validator, $rows);
            $this->checkSkus($validator, $rows);
        });
    }

    /**
     * @param  Collection<string, array<string, mixed>>  $attributes
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    private function checkOptions(Validator $validator, Collection $attributes, Collection $rows): void
    {
        $lower = fn (mixed $value): string => mb_strtolower(trim((string) $value));
        $seen = [];

        foreach ($rows as $row) {
            $choice = $attributes->map(fn (array $attribute, string $key): string => $lower($row['options'][$key] ?? ''));

            foreach ($choice as $key => $value) {
                if ($value !== '' && ! in_array($value, array_map($lower, $attributes[$key]['values']), true)) {
                    $validator->errors()->add('variant_rows', "{$row['options'][$key]} is not one of the {$attributes[$key]['name']} values.");
                }
            }

            $signature = $choice->implode('|');

            if (isset($seen[$signature])) {
                $validator->errors()->add('variant_rows', 'Two variations have the same options: '.($choice->filter()->implode(', ') ?: 'any').'.');
            }

            $seen[$signature] = true;
        }
    }

    /** @param Collection<int, array<string, mixed>> $rows */
    private function checkPrices(Validator $validator, Collection $rows): void
    {
        foreach ($rows as $row) {
            $regular = (int) ($row['price'] ?? $this->input('price'));

            if (($row['sale_price'] ?? null) !== null && (int) $row['sale_price'] >= $regular) {
                $validator->errors()->add('variant_rows', 'A variation’s sale price must be lower than its regular price ('.money($regular).').');
            }
        }
    }

    /** @param Collection<int, array<string, mixed>> $rows */
    private function checkSkus(Validator $validator, Collection $rows): void
    {
        $skus = $rows->pluck('sku')->filter()->map(fn (string $sku): string => mb_strtolower($sku));

        if ($skus->duplicates()->isNotEmpty()) {
            $validator->errors()->add('variant_rows', 'Two variations share the SKU '.$skus->duplicates()->first().'.');
        }

        $taken = ProductVariant::query()->whereIn('sku', $rows->pluck('sku')->filter())->where('product_id', '!=', $this->route('product')?->id ?? 0)->pluck('sku');

        if ($taken->isNotEmpty()) {
            $validator->errors()->add('variant_rows', 'Another product already uses SKU '.$taken->join(', ').'.');
        }
    }

    /**
     * Parse the comma-separated size chart into rows of cells.
     *
     * @return list<list<string>>|null
     */
    public function sizeChart(): ?array
    {
        $rows = collect(preg_split('/\R/', (string) $this->input('size_chart')) ?: [])
            ->map(fn (string $line): array => array_map('trim', explode(',', $line)))
            ->filter(fn (array $cells): bool => $cells !== [''])
            ->values();

        return $rows->isEmpty() ? null : $rows->all();
    }
}
