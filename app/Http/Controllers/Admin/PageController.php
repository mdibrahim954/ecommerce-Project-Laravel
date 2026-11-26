<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(): View
    {
        return view('admin.pages.index', ['pages' => Page::query()->orderBy('footer_group')->orderBy('sort_order')->get()]);
    }

    public function create(): View
    {
        return view('admin.pages.form', ['page' => new Page(['is_active' => true, 'footer_group' => 'information'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new Page);

        return redirect()->route('admin.pages.index')->with('status', 'Page created.');
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.form', ['page' => $page]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $this->save($request, $page);

        return redirect()->route('admin.pages.index')->with('status', 'Page saved.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return back()->with('status', "{$page->title} deleted.");
    }

    private function save(Request $request, Page $page): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:50000'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'footer_group' => ['nullable', Rule::in(['information', 'more'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $page->fill([
            ...$data,
            'slug' => Page::uniqueSlug($data['slug'] ?? $data['title'], $page->id),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ])->save();
    }
}
