<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        return view('admin.banners.index', [
            'banners' => Banner::query()->orderBy('position')->orderBy('sort_order')->get()->groupBy('position'),
        ]);
    }

    public function create(): View
    {
        return view('admin.banners.form', ['banner' => new Banner(['position' => 'hero', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new Banner);

        return redirect()->route('admin.banners.index')->with('status', 'Banner created.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', ['banner' => $banner]);
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $this->save($request, $banner);

        return redirect()->route('admin.banners.index')->with('status', 'Banner saved.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        Media::delete($banner->image);
        $banner->delete();

        return back()->with('status', 'Banner deleted.');
    }

    private function save(Request $request, Banner $banner): void
    {
        $data = $request->validate([
            'position' => ['required', Rule::in(array_keys(Banner::POSITIONS))],
            'title' => ['required', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'link' => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https?://)#'],
            'button_text' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => [$banner->exists ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], ['link.regex' => 'Start the link with / for a page on this site, or https:// for another site.']);

        $data['sort_order'] ??= 0;
        $data['is_active'] = $request->boolean('is_active');
        unset($data['image']);

        if ($request->hasFile('image')) {
            Media::delete($banner->image);
            $data['image'] = Media::store($request->file('image'), 'banners');
        }

        $banner->fill($data)->save();
    }
}
