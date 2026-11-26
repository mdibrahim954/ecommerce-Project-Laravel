<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function index(): View
    {
        return view('admin.attributes.index', ['attributes' => ProductAttribute::query()->shared()->with('values')->withCount('products')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $attribute = ProductAttribute::query()->create([...$data, 'slug' => ProductAttribute::uniqueSlug($data['name'])]);

        foreach (array_filter(array_map('trim', explode(',', (string) $request->input('values')))) as $name) {
            $attribute->valueNamed(mb_substr($name, 0, 60));
        }

        return redirect()->route('admin.attributes.edit', $attribute)->with('status', "{$attribute->name} added.");
    }

    public function edit(ProductAttribute $attribute): View
    {
        abort_unless($attribute->isShared(), 404);

        return view('admin.attributes.edit', ['attribute' => $attribute->load(['values' => fn ($values) => $values->withCount('variants')])]);
    }

    public function update(Request $request, ProductAttribute $attribute): RedirectResponse
    {
        abort_unless($attribute->isShared(), 404);
        $attribute->update($this->validated($request, $attribute));

        return back()->with('status', "{$attribute->name} saved.");
    }

    public function destroy(ProductAttribute $attribute): RedirectResponse
    {
        abort_unless($attribute->isShared(), 404);

        if ($attribute->products()->withTrashed()->exists()) {
            return back()->withErrors(['attribute' => "{$attribute->name} is used by products. Remove it from them first."]);
        }

        $attribute->values->each(fn (ProductAttributeValue $value) => Media::delete($value->image));
        $attribute->delete();

        return redirect()->route('admin.attributes.index')->with('status', "{$attribute->name} deleted.");
    }

    public function storeValue(Request $request, ProductAttribute $attribute): RedirectResponse
    {
        abort_unless($attribute->isShared(), 404);
        $data = $this->validatedValue($request, $attribute);
        $value = $attribute->valueNamed($data['name']);
        $this->saveValue($request, $value, $data);

        return back()->with('status', "{$value->name} added.");
    }

    public function updateValue(Request $request, ProductAttributeValue $value): RedirectResponse
    {
        abort_unless($value->attribute->isShared(), 404);
        $this->saveValue($request, $value, $this->validatedValue($request, $value->attribute, $value));

        return back()->with('status', "{$value->name} saved.");
    }

    public function destroyValue(ProductAttributeValue $value): RedirectResponse
    {
        abort_unless($value->attribute->isShared(), 404);

        if ($value->variants()->exists() || DB::table('attribute_value_product')->where('product_attribute_value_id', $value->id)->exists()) {
            return back()->withErrors(['value' => "{$value->name} is used by products. Remove it from them first."]);
        }

        Media::delete($value->image);
        $value->delete();

        return back()->with('status', "{$value->name} deleted.");
    }

    /** @return array{name: string, type: string, is_filterable: bool, sort_order: int} */
    private function validated(Request $request, ?ProductAttribute $attribute = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('product_attributes')->whereNull('product_id')->ignore($attribute?->id)],
            'type' => ['required', Rule::in(array_keys(ProductAttribute::TYPES))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'values' => ['nullable', 'string', 'max:2000'],
        ], ['name.unique' => 'An attribute with this name already exists.']);

        return ['name' => $data['name'], 'type' => $data['type'], 'is_filterable' => $request->boolean('is_filterable'), 'sort_order' => (int) ($data['sort_order'] ?? 0)];
    }

    /** @return array{name: string, color_hex?: ?string, sort_order?: ?int} */
    private function validatedValue(Request $request, ProductAttribute $attribute, ?ProductAttributeValue $value = null): array
    {
        $data = $request->validateWithBag('value', [
            'name' => ['required', 'string', 'max:60'],
            'color_hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $isTaken = $attribute->values()->get()->contains(fn (ProductAttributeValue $other): bool => $other->id !== $value?->id && mb_strtolower($other->name) === mb_strtolower(trim($data['name'])));

        if ($isTaken) {
            throw ValidationException::withMessages(['name' => "{$attribute->name} already has a value called {$data['name']}."])->errorBag('value');
        }

        return $data;
    }

    /** @param array{name: string, color_hex?: ?string, sort_order?: ?int} $data */
    private function saveValue(Request $request, ProductAttributeValue $value, array $data): void
    {
        $value->fill([
            'name' => trim($data['name']),
            'color_hex' => $value->attribute->type === 'color' ? ($data['color_hex'] ?? $value->color_hex) : $value->color_hex,
            'sort_order' => $data['sort_order'] ?? $value->sort_order,
        ]);

        if ($request->hasFile('image')) {
            Media::delete($value->image);
            $value->image = Media::store($request->file('image'), 'attributes', 300);
        }

        $value->save();
    }
}
