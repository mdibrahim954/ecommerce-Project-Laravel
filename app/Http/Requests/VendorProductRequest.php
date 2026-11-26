<?php

namespace App\Http\Requests;

use App\Http\Requests\Admin\ProductRequest;
use App\Models\ProductAttribute;
use Illuminate\Validation\Validator;

class VendorProductRequest extends ProductRequest
{
    public function authorize(): bool
    {
        $vendor = $this->user()?->vendor;
        $product = $this->route('product');

        return $vendor !== null && $vendor->isApproved() && ($product === null || $product->vendor_id === $vendor->id);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['vendor_id'], $rules['approval']);

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);

        $validator->after(function (Validator $validator): void {
            $rows = collect((array) $this->input('attribute_rows'))->filter(fn (mixed $row): bool => is_array($row) && ! empty($row['id']));

            foreach (ProductAttribute::query()->shared()->whereKey($rows->pluck('id'))->with('values')->get() as $attribute) {
                $known = $attribute->values->map(fn ($value): string => mb_strtolower($value->name))->all();

                foreach ((array) ($rows->firstWhere('id', $attribute->id)['values'] ?? []) as $name) {
                    if (is_string($name) && ! in_array(mb_strtolower(trim($name)), $known, true)) {
                        $validator->errors()->add('attribute_rows', "{$name} is not available for {$attribute->name}. Choose from the list, or add your own attribute.");
                    }
                }
            }
        });
    }
}
