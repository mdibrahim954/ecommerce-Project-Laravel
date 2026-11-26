@props(['model', 'titleHint' => 'Up to 60 characters shows fully in Google. Uses the name when left empty.'])
<section class="card space-y-4 p-5 sm:p-6" aria-label="Search engines" x-data="{ title: @js(old('meta_title', $model->meta_title) ?? ''), text: @js(old('meta_description', $model->meta_description) ?? '') }">
    <h2 class="card-title">Search engines (SEO)</h2>
    <div>
        <label for="meta_title" class="field-label">Title <span class="font-normal text-muted">(optional)</span></label>
        <input id="meta_title" name="meta_title" x-model="title" maxlength="70" class="field">
        <p class="mt-1.5 flex justify-between gap-3 text-xs text-gray-500"><span>{{ $titleHint }}</span><span x-text="title.length + '/60'" :class="title.length > 60 && 'text-sale-deep'"></span></p>
    </div>
    <div>
        <label for="meta_description" class="field-label">Description <span class="font-normal text-muted">(optional)</span></label>
        <textarea id="meta_description" name="meta_description" x-model="text" maxlength="170" rows="3" class="field" style="height:auto"></textarea>
        <p class="mt-1.5 flex justify-between gap-3 text-xs text-gray-500"><span>Shown under the title in search results.</span><span x-text="text.length + '/160'" :class="text.length > 160 && 'text-sale-deep'"></span></p>
    </div>
</section>
