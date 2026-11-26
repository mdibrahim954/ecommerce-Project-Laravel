<section class="card overflow-hidden" aria-label="Product data" x-data="productData(@js($editor))">
    <input type="hidden" name="attribute_rows" :value="JSON.stringify(attributeRows())">
    <input type="hidden" name="variant_rows" :value="JSON.stringify(variantRows())">
    <input type="hidden" name="simple" :value="JSON.stringify(simple)">

    <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 p-5 sm:px-6 dark:border-gray-800">
        <h2 class="card-title">Product data</h2>
        <label for="type" class="sr-only">Product type</label>
        <select id="type" name="type" x-model="type" class="field h-10 w-auto py-1">@foreach (App\Models\Product::TYPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
        <p class="text-xs text-gray-500" x-text="type === 'simple' ? 'One version with one price and stock.' : 'Several versions, each with its own price, stock and photo.'"></p>
    </div>

    <div class="grid md:grid-cols-[170px_minmax(0,1fr)]">
        <div class="no-scrollbar flex overflow-x-auto border-gray-200 bg-gray-50 max-md:border-b md:flex-col md:border-r dark:border-gray-800 dark:bg-white/3" role="tablist" aria-label="Product data">
            @foreach (['general' => ['General', 'tag', 'true'], 'inventory' => ['Inventory', 'package', "type === 'simple'"], 'attributes' => ['Attributes', 'layers', 'true'], 'variations' => ['Variations', 'grid', "type === 'variable'"]] as $key => [$label, $icon, $when])
                <button type="button" role="tab" x-show="{{ $when }}" @click="tab = '{{ $key }}'" :aria-selected="activeTab === '{{ $key }}'" class="flex min-h-12 shrink-0 items-center gap-2.5 px-4 text-left font-medium" :class="activeTab === '{{ $key }}' ? 'bg-white text-brand-600 dark:bg-gray-900 dark:text-brand-300' : 'text-gray-600 hover:text-brand-600 dark:text-gray-400'"><x-icon name="{{ $icon }}" class="size-[18px]" />{{ $label }}@if ($key === 'variations')<span x-show="variants.length" x-text="variants.length" class="rounded-full bg-brand-100 px-2 text-xs text-brand-700"></span>@endif</button>
            @endforeach
        </div>

        <div class="min-w-0 p-5 sm:p-6">
            {{-- General --}}
            <div role="tabpanel" x-show="activeTab === 'general'" class="grid gap-4 sm:grid-cols-2">
                <x-field name="price" label="Regular price (৳)" type="number" min="1" required :value="$product->price" x-model.number="price" />
                <x-field name="sale_price" label="Sale price (৳)" type="number" min="1" :value="$product->sale_price" />
                <p class="text-xs text-gray-500 sm:col-span-2" x-show="type === 'variable'">Variations without their own price use these prices.</p>
                <label x-show="type === 'simple'"><span class="field-label">Weight (grams) <span class="font-normal text-muted">(optional)</span></span><input type="number" min="0" x-model="simple.weight" class="field"></label>
            </div>

            {{-- Inventory --}}
            <div role="tabpanel" x-show="activeTab === 'inventory'" x-cloak class="space-y-4">
                <label class="flex items-center gap-2.5"><input type="checkbox" x-model="simple.manage_stock" class="check">Count stock for this product</label>
                <label class="block max-w-xs" x-show="simple.manage_stock"><span class="field-label">Stock</span><input type="number" min="0" x-model="simple.stock" class="field"></label>
                <p class="text-xs text-gray-500" x-show="! simple.manage_stock">Always in stock.</p>
            </div>

            {{-- Attributes --}}
            <div role="tabpanel" x-show="activeTab === 'attributes'" x-cloak class="space-y-4">
                <div class="flex flex-wrap gap-2">
                    <label for="add-attribute" class="sr-only">Add an attribute</label>
                    <select id="add-attribute" class="field w-auto flex-1 basis-48" @change="addShared($event.target.value); $event.target.value = ''"><option value="">Add existing attribute…</option><template x-for="option in unusedShared" :key="option.id"><option :value="option.id" x-text="option.name"></option></template></select>
                    <button type="button" class="btn btn-outline" @click="addOwn"><x-icon name="plus" />New for this product</button>
                </div>
                <p x-show="attributes.length === 0" class="rounded-xl bg-gray-50 p-6 text-center text-gray-500 dark:bg-white/3">Add attributes such as Size, Color or Material. @if ($area === 'admin')Manage shared ones under <a href="{{ route('admin.attributes.index') }}" class="text-brand-600 underline dark:text-brand-300">Attributes</a>.@endif</p>
                <template x-for="(attribute, index) in attributes" :key="attribute.key">
                    <div class="rounded-xl border border-gray-200 dark:border-gray-800">
                        <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 bg-gray-50 px-4 py-2.5 dark:border-gray-800 dark:bg-white/3">
                            <span x-show="attribute.shared" class="flex-1 font-medium text-gray-800 dark:text-white/90" x-text="attribute.name"></span>
                            <div x-show="! attribute.shared" class="flex flex-1 flex-wrap gap-2"><input x-model="attribute.name" placeholder="Attribute name" maxlength="60" aria-label="Attribute name" class="field h-10 w-auto flex-1 basis-36"><select x-model="attribute.type" aria-label="Show as" class="field h-10 w-auto py-1">@foreach (['button' => 'Buttons', 'select' => 'Drop-down list'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                            <button type="button" class="icon-btn disabled:opacity-25" :disabled="index === 0" @click="moveAttribute(index, -1)" aria-label="Move up"><x-icon name="arrow-up" class="size-[18px]" /></button>
                            <button type="button" class="icon-btn disabled:opacity-25" :disabled="index === attributes.length - 1" @click="moveAttribute(index, 1)" aria-label="Move down"><x-icon name="arrow-down" class="size-[18px]" /></button>
                            <button type="button" class="icon-btn hover:text-red-600!" @click="removeAttribute(index)" :aria-label="`Remove ${attribute.name}`"><x-icon name="trash" class="size-[18px]" /></button>
                        </div>
                        <div class="space-y-3 p-4">
                            <ul class="flex flex-wrap gap-2" x-show="attribute.values.length"><template x-for="value in attribute.values" :key="value"><li class="inline-flex items-center gap-1 rounded-lg bg-brand-50 py-1 pr-1 pl-3 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300"><span x-text="value"></span><button type="button" class="grid size-7 place-items-center rounded hover:bg-brand-100 dark:hover:bg-brand-500/20" @click="removeValue(attribute, value)" :aria-label="`Remove ${value}`"><x-icon name="close" class="size-3.5" /></button></li></template></ul>
                            <div class="flex flex-wrap gap-2">
                                <input x-model="attribute.draft" @keydown.enter.prevent="addValues(attribute)" :list="`values-${attribute.key}`" placeholder="Type values, separated by commas" aria-label="New values" class="field h-10 w-auto flex-1 basis-48"><datalist :id="`values-${attribute.key}`"><template x-for="option in unusedValues(attribute)" :key="option"><option :value="option"></option></template></datalist>
                                <button type="button" class="btn btn-outline min-h-10 px-4 py-1" @click="addValues(attribute)">Add</button>
                                <button type="button" class="btn btn-outline min-h-10 px-4 py-1" x-show="unusedValues(attribute).length" @click="attribute.values = [...attribute.values, ...unusedValues(attribute)]">Select all</button>
                            </div>
                            <div class="flex flex-wrap gap-x-6 gap-y-2"><label class="flex items-center gap-2.5"><input type="checkbox" x-model="attribute.is_visible" class="check">Visible on the product page</label><label class="flex items-center gap-2.5" x-show="type === 'variable'"><input type="checkbox" x-model="attribute.is_variation" class="check">Used for variations</label></div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Variations --}}
            <div role="tabpanel" x-show="activeTab === 'variations'" x-cloak class="space-y-4">
                <p x-show="variationAttributes.length === 0" class="rounded-xl bg-gray-50 p-6 text-center text-gray-500 dark:bg-white/3">First add an attribute with values and tick “Used for variations” under <button type="button" class="text-brand-600 underline dark:text-brand-300" @click="tab = 'attributes'">Attributes</button>.</p>
                <div x-show="variationAttributes.length" class="space-y-4">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary" @click="generate"><x-icon name="grid" />Generate all variations</button>
                        <button type="button" class="btn btn-outline" @click="addVariant()"><x-icon name="plus" />Add one</button>
                        <label for="bulk" class="sr-only">Change all variations</label>
                        <select id="bulk" x-show="variants.length" class="field w-auto" @change="openBulk($event.target.value); $event.target.value = ''"><option value="">Change all…</option><option value="price">Set regular prices</option><option value="increase">Raise or lower prices by %</option><option value="sale">Set sale prices by % off</option><option value="clear-sale">Remove sale prices</option><option value="stock">Set stock</option><option value="weight">Set weight</option><option value="enable">Enable all</option><option value="disable">Disable all</option><option value="delete">Delete all</option></select>
                    </div>
                    <div x-show="bulk" class="flex flex-wrap items-end gap-2 rounded-xl border border-brand-200 bg-brand-50 p-4 dark:border-brand-500/30 dark:bg-brand-500/10">
                        <label x-show="bulkNeedsNumber" class="flex-1 basis-40"><span class="field-label" x-text="bulkLabel"></span><input type="number" x-model="bulkValue" class="field" @keydown.enter.prevent="applyBulk"></label>
                        <p x-show="! bulkNeedsNumber" class="flex-1 py-2" x-text="bulkLabel"></p>
                        <button type="button" class="btn btn-primary" @click="applyBulk">Apply to all</button><button type="button" class="btn btn-outline" @click="bulk = ''">Cancel</button>
                    </div>
                    <p x-show="message" x-text="message" class="text-sm text-brand-700 dark:text-brand-300" role="status"></p>
                    <p x-show="variants.length === 0" class="rounded-xl bg-gray-50 p-6 text-center text-gray-500 dark:bg-white/3">No variations yet. Generate them from your attributes.</p>

                    <template x-for="(variant, index) in variants" :key="variant.key">
                        <div class="rounded-xl border border-gray-200 dark:border-gray-800" :class="! variant.is_active && 'opacity-70'">
                            <div class="flex flex-wrap items-center gap-2 bg-gray-50 px-3 py-2.5 dark:bg-white/3">
                                <img x-show="imageOf(variant)" :src="imageOf(variant)" alt="" class="size-10 rounded-md object-cover">
                                <template x-for="attribute in variationAttributes" :key="attribute.key"><select x-model="variant.options[attribute.key]" :aria-label="attribute.name" class="field h-9 w-auto px-2 py-1"><option value="" x-text="`Any ${attribute.name}`"></option><template x-for="value in attribute.values" :key="value"><option :value="value" :selected="variant.options[attribute.key] === value" x-text="value"></option></template></select></template>
                                <span class="ml-auto text-xs text-gray-500" x-text="summaryOf(variant)"></span>
                                <button type="button" class="icon-btn" @click="variant.open = ! variant.open" :aria-expanded="variant.open" aria-label="Edit variation"><span class="transition-transform" :class="variant.open && 'rotate-180'"><x-icon name="chevron-down" class="size-[18px]" /></span></button>
                                <button type="button" class="icon-btn hover:text-red-600!" @click="variants.splice(index, 1)" aria-label="Remove variation"><x-icon name="trash" class="size-[18px]" /></button>
                            </div>
                            <div x-show="variant.open" x-collapse>
                                <div class="grid gap-4 border-t border-gray-200 p-4 sm:grid-cols-2 lg:grid-cols-3 dark:border-gray-800">
                                    <label><span class="field-label">SKU</span><input x-model="variant.sku" maxlength="80" placeholder="Made automatically" class="field"></label>
                                    <label><span class="field-label">Regular price (৳)</span><input type="number" min="1" x-model="variant.price" :placeholder="price || 'Same as product'" class="field"></label>
                                    <label><span class="field-label">Sale price (৳)</span><input type="number" min="1" x-model="variant.sale_price" class="field"></label>
                                    <div><label class="mb-1.5 flex items-center gap-2.5 text-sm"><input type="checkbox" x-model="variant.manage_stock" class="check">Count stock</label><input type="number" min="0" x-model="variant.stock" aria-label="Stock" :disabled="! variant.manage_stock" class="field disabled:opacity-50"></div>
                                    <label><span class="field-label">Weight (grams)</span><input type="number" min="0" x-model="variant.weight" class="field"></label>
                                    <div class="flex flex-col justify-end gap-2.5 pb-1"><label class="flex items-center gap-2.5"><input type="checkbox" x-model="variant.is_active" class="check">Enabled</label><label class="flex items-center gap-2.5"><input type="radio" name="default_variant" :checked="variant.is_default" @change="variants.forEach((other) => other.is_default = other.key === variant.key)" class="check">Selected first on the product page</label></div>
                                    <div class="sm:col-span-2 lg:col-span-3"><span class="field-label">Photo</span>
                                        <div class="flex flex-wrap items-center gap-2"><button type="button" class="grid size-14 place-items-center rounded-lg border-2 text-xs" :class="! variant.image_id && ! variant.preview ? 'border-brand-600' : 'border-gray-200 dark:border-gray-700'" @click="variant.image_id = null; clearFile(variant)">None</button><template x-for="image in images" :key="image.id"><button type="button" class="overflow-hidden rounded-lg border-2" :class="variant.image_id === image.id && ! variant.preview ? 'border-brand-600' : 'border-gray-200 dark:border-gray-700'" @click="variant.image_id = image.id; clearFile(variant)" aria-label="Use this photo"><img :src="image.url" alt="" class="size-13 object-cover"></button></template><label class="btn btn-outline min-h-10 cursor-pointer px-4 py-1 has-focus-visible:outline-2"><x-icon name="image" />Upload<input type="file" :id="`file-${variant.key}`" :name="`variant_images[${variant.key}]`" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickFile(variant, $event)"></label><img x-show="variant.preview" :src="variant.preview" alt="New photo" class="size-14 rounded-lg border-2 border-brand-600 object-cover"></div>
                                    </div>
                                    <label class="sm:col-span-2 lg:col-span-3"><span class="field-label">Description</span><textarea x-model="variant.description" maxlength="500" rows="2" class="field h-auto!"></textarea></label>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</section>
