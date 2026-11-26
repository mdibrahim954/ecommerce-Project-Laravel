<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        return view('admin.menus.index', [
            'items' => MenuItem::tree(),
            'categories' => Category::query()->whereNull('parent_id')->with('children')->orderBy('sort_order')->get(),
            'pages' => Page::query()->orderBy('title')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $parent = MenuItem::query()->find($request->integer('parent'));

        return $this->form(new MenuItem(['parent_id' => $parent && $parent->depth() < MenuItem::MAX_DEPTH ? $parent->id : null]));
    }

    public function store(Request $request): RedirectResponse
    {
        $item = $this->save($request, new MenuItem);

        return $this->backToTree($item, "{$item->label} added to the menu.");
    }

    /** Add several categories or pages at once. */
    public function storeMany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'pages' => ['nullable', 'array'],
            'pages.*' => ['integer', 'exists:pages,id'],
            'with_children' => ['nullable', 'boolean'],
        ]);

        if (empty($data['categories']) && empty($data['pages'])) {
            throw ValidationException::withMessages(['categories' => 'Choose at least one item to add.']);
        }

        DB::transaction(function () use ($data, $request): void {
            foreach (Category::query()->with('children')->whereKey($data['categories'] ?? [])->orderBy('sort_order')->get() as $category) {
                $item = $this->append(null, ['label' => $category->name, 'type' => 'category', 'category_id' => $category->id]);

                if ($request->boolean('with_children')) {
                    foreach ($category->children as $child) {
                        $this->append($item->id, ['label' => $child->name, 'type' => 'category', 'category_id' => $child->id]);
                    }
                }
            }

            foreach (Page::query()->whereKey($data['pages'] ?? [])->get() as $page) {
                $this->append(null, ['label' => $page->title, 'type' => 'page', 'page_id' => $page->id]);
            }
        });

        return redirect()->route('admin.menus.index')->with('status', 'Added to the menu.');
    }

    public function edit(MenuItem $menu): View
    {
        return $this->form($menu);
    }

    public function update(Request $request, MenuItem $menu): RedirectResponse
    {
        $this->save($request, $menu);

        return $this->backToTree($menu, "{$menu->label} saved.");
    }

    public function toggle(MenuItem $menu): RedirectResponse
    {
        $menu->update(['is_active' => ! $menu->is_active]);

        return $this->backToTree($menu, $menu->is_active ? "{$menu->label} is shown." : "{$menu->label} is hidden.");
    }

    /** Move an item before, after or inside another one. */
    public function place(Request $request, MenuItem $menu): RedirectResponse
    {
        $data = $request->validate([
            'target_id' => ['required', 'integer', Rule::exists('menu_items', 'id'), Rule::notIn([$menu->id])],
            'position' => ['required', Rule::in(['before', 'after', 'inside'])],
        ]);

        $target = MenuItem::query()->findOrFail($data['target_id']);
        $parent = $data['position'] === 'inside' ? $target : $target->parent;

        if (! $menu->fitsUnder($parent)) {
            throw ValidationException::withMessages(['menu' => "{$menu->label} does not fit there. The menu can go ".MenuItem::MAX_DEPTH.' levels deep.']);
        }

        DB::transaction(function () use ($menu, $target, $parent, $data): void {
            $ids = MenuItem::query()->siblings($parent?->id)->whereKeyNot($menu->id)->pluck('id')->all();
            $index = $data['position'] === 'inside' ? count($ids) : (int) array_search($target->id, $ids, true) + ($data['position'] === 'after' ? 1 : 0);
            array_splice($ids, $index, 0, [$menu->id]);
            $menu->update(['parent_id' => $parent?->id]);

            foreach ($ids as $order => $id) {
                MenuItem::query()->whereKey($id)->update(['sort_order' => $order + 1]);
            }
        });

        return $this->backToTree($menu, "{$menu->label} moved.");
    }

    public function destroy(MenuItem $menu): RedirectResponse
    {
        foreach (MenuItem::query()->whereKey($menu->branchIds())->pluck('image') as $image) {
            Media::delete($image);
        }

        $menu->delete();

        return redirect()->route('admin.menus.index')->with('status', "{$menu->label} removed from the menu.");
    }

    private function form(MenuItem $item): View
    {
        $allowed = fn (MenuItem $parent): bool => $item->fitsUnder($parent);

        return view('admin.menus.form', [
            'item' => $item,
            'depth' => $item->depth(),
            'parents' => MenuItem::tree()->flatMap(fn (MenuItem $top): array => [$top, ...$top->children])->filter($allowed)->values(),
            'categories' => Category::query()->whereNull('parent_id')->with('children')->orderBy('sort_order')->get(),
            'pages' => Page::query()->orderBy('title')->get(),
        ]);
    }

    private function save(Request $request, MenuItem $item): MenuItem
    {
        $type = $request->input('type');

        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'type' => ['required', Rule::in(array_keys(MenuItem::TYPES))],
            'url' => [Rule::requiredIf($type === 'custom'), 'nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https?://|mailto:|tel:)#'],
            'category_id' => [Rule::requiredIf($type === 'category'), 'nullable', 'exists:categories,id'],
            'page_id' => [Rule::requiredIf($type === 'page'), 'nullable', 'exists:pages,id'],
            'parent_id' => ['nullable', 'integer', 'exists:menu_items,id'],
            'layout' => ['nullable', Rule::in(array_keys(MenuItem::LAYOUTS))],
            'badge' => ['nullable', 'string', 'max:20'],
            'badge_color' => ['nullable', Rule::in(array_keys(MenuItem::BADGE_COLORS))],
            'text_color' => ['nullable', Rule::in(array_keys(MenuItem::TEXT_COLORS))],
            'visibility' => ['nullable', Rule::in(array_keys(MenuItem::VISIBILITIES))],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'url.regex' => 'Start the link with / for a page on this site, or https:// for another site.',
            'url.required' => 'Enter a link, or choose “Heading without a link”.',
            'category_id.required' => 'Choose a category.',
            'page_id.required' => 'Choose a page.',
        ]);

        $parent = MenuItem::query()->find($data['parent_id'] ?? null);

        if (! $item->fitsUnder($parent)) {
            throw ValidationException::withMessages(['parent_id' => 'The menu can go '.MenuItem::MAX_DEPTH.' levels deep, and an item cannot sit inside itself.']);
        }

        $hasMoved = ! $item->exists || $item->parent_id !== $parent?->id;

        $item->fill([
            'parent_id' => $parent?->id,
            'label' => $data['label'],
            'type' => $data['type'],
            'url' => $data['type'] === 'custom' ? $data['url'] : null,
            'category_id' => $data['type'] === 'category' ? $data['category_id'] : null,
            'page_id' => $data['type'] === 'page' ? $data['page_id'] : null,
            'layout' => $data['layout'] ?? 'dropdown',
            'badge' => $data['badge'] ?? null,
            'badge_color' => $data['badge_color'] ?? 'sale',
            'text_color' => $data['text_color'] ?? 'default',
            'visibility' => $data['visibility'] ?? 'all',
            'opens_new_tab' => $request->boolean('opens_new_tab'),
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($hasMoved) {
            $item->sort_order = (int) MenuItem::query()->where('parent_id', $parent?->id)->max('sort_order') + 1;
        }

        if ($request->boolean('remove_image') || $request->hasFile('image')) {
            Media::delete($item->image);
            $item->image = null;
        }

        if ($request->hasFile('image')) {
            $item->image = Media::store($request->file('image'), 'menus', 900);
        }

        $item->save();

        return $item;
    }

    /** @param array<string, mixed> $attributes */
    private function append(?int $parentId, array $attributes): MenuItem
    {
        return MenuItem::query()->create([
            ...$attributes,
            'parent_id' => $parentId,
            'sort_order' => (int) MenuItem::query()->where('parent_id', $parentId)->max('sort_order') + 1,
        ]);
    }

    private function backToTree(MenuItem $item, string $status): RedirectResponse
    {
        return redirect()->to(route('admin.menus.index').'#item-'.$item->id)->with('status', $status);
    }
}
