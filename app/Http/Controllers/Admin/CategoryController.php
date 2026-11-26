<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()
                ->whereNull('parent_id')
                ->withCount('products')
                ->with(['children' => fn ($children) => $children->withCount('products')])
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Category(['is_active' => true, 'layout' => 'sidebar']));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new Category);

        return redirect()->route('admin.categories.index')->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return $this->form($category);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->save($request, $category);

        return redirect()->route('admin.categories.index')->with('status', 'Category saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if (Product::withTrashed()->where('category_id', $category->id)->exists()) {
            return back()->withErrors(['category' => "Move the products out of {$category->name} before deleting it, or hide it instead."]);
        }

        Media::delete($category->image);
        $category->delete();

        return back()->with('status', "{$category->name} deleted.");
    }

    private function form(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'parents' => Category::query()->whereNull('parent_id')->when($category->exists, fn ($query) => $query->whereKeyNot($category->id))->orderBy('name')->get(),
        ]);
    }

    private function save(Request $request, Category $category): void
    {
        $hasChildren = $category->exists && $category->children()->exists();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100'],
            'parent_id' => [
                'nullable',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                Rule::notIn(array_filter([$category->id])),
                Rule::prohibitedIf($hasChildren),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'layout' => ['required', Rule::in(['sidebar', 'topbar'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], ['parent_id.prohibited' => 'A category with sub-categories cannot have a parent.']);

        $category->fill([
            'name' => $data['name'],
            'slug' => Category::uniqueSlug($data['slug'] ?? $data['name'], $category->id),
            'parent_id' => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'layout' => $data['layout'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        if ($request->hasFile('image')) {
            Media::delete($category->image);
            $category->image = Media::store($request->file('image'), 'categories', 1000);
        }

        $category->save();
    }
}
