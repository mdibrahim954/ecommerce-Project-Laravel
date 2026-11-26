@foreach ($groups as $group)
    @php($attribute = $group['attribute'])
    <div class="mt-6">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-sans text-sm font-semibold" id="option-{{ $attribute->id }}">{{ $attribute->name }}: <span class="font-normal" x-text="chosenName({{ $attribute->id }})"></span></h2>
            @if ($loop->first && $product->size_chart)<a href="#product-tabs" @click="tab = 'size'" class="text-sm text-brand-600 underline underline-offset-2 hover:text-brand-700">Size chart</a>@endif
        </div>
        @if ($attribute->type === 'select')
            <select class="field mt-2.5 max-w-xs" aria-labelledby="option-{{ $attribute->id }}" @change="pick({{ $attribute->id }}, Number($event.target.value))">
                @foreach ($group['values'] as $value)<option value="{{ $value->id }}" :selected="selected[{{ $attribute->id }}] === {{ $value->id }}" :disabled="! isOffered({{ $attribute->id }}, {{ $value->id }})">{{ $value->name }}</option>@endforeach
            </select>
        @else
            <div class="mt-2.5 flex flex-wrap gap-2.5" role="group" aria-labelledby="option-{{ $attribute->id }}">
                @foreach ($group['values'] as $value)
                    @if ($attribute->type === 'color')
                        <button type="button" @click="pick({{ $attribute->id }}, {{ $value->id }})" :aria-pressed="selected[{{ $attribute->id }}] === {{ $value->id }}" :disabled="! isOffered({{ $attribute->id }}, {{ $value->id }})" aria-label="{{ $value->name }}" title="{{ $value->name }}" class="size-10 rounded border-2 border-line p-0.5 disabled:cursor-not-allowed disabled:opacity-30" :class="{ 'border-brand-600!': selected[{{ $attribute->id }}] === {{ $value->id }}, 'opacity-55': ! isAvailable({{ $attribute->id }}, {{ $value->id }}) }"><span class="block size-full rounded-xs border border-black/10" style="background:{{ $value->color_hex ?? '#e5e7eb' }}"></span></button>
                    @elseif ($attribute->type === 'image' && $value->imageUrl())
                        <button type="button" @click="pick({{ $attribute->id }}, {{ $value->id }})" :aria-pressed="selected[{{ $attribute->id }}] === {{ $value->id }}" :disabled="! isOffered({{ $attribute->id }}, {{ $value->id }})" aria-label="{{ $value->name }}" title="{{ $value->name }}" class="size-14 overflow-hidden rounded border-2 border-line p-0.5 disabled:cursor-not-allowed disabled:opacity-30" :class="{ 'border-brand-600!': selected[{{ $attribute->id }}] === {{ $value->id }}, 'opacity-55': ! isAvailable({{ $attribute->id }}, {{ $value->id }}) }"><img src="{{ $value->imageUrl() }}" alt="" class="size-full rounded-xs object-cover"></button>
                    @else
                        <button type="button" @click="pick({{ $attribute->id }}, {{ $value->id }})" :aria-pressed="selected[{{ $attribute->id }}] === {{ $value->id }}" :disabled="! isOffered({{ $attribute->id }}, {{ $value->id }})" class="min-h-11 min-w-12 rounded border border-line px-3 text-sm font-medium disabled:cursor-not-allowed disabled:border-dashed disabled:text-muted/50 disabled:line-through" :class="{ 'border-ink! bg-ink text-white!': selected[{{ $attribute->id }}] === {{ $value->id }}, 'enabled:hover:border-brand-600': selected[{{ $attribute->id }}] !== {{ $value->id }}, 'border-dashed text-muted line-through': selected[{{ $attribute->id }}] !== {{ $value->id }} && ! isAvailable({{ $attribute->id }}, {{ $value->id }}) }">{{ $value->name }}</button>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
@endforeach
