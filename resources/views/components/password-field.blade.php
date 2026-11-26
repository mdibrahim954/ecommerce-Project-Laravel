@props(['name', 'label', 'hint' => null])
<div {{ $attributes->only('class') }} x-data="{ shown: false }">
    <label for="{{ $name }}" class="field-label">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="password" :type="shown ? 'text' : 'password'" required {{ $attributes->except('class') }} @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror @class(['field pr-12', 'border-sale!' => $errors->has($name)])>
        <button type="button" @click="shown = ! shown" class="absolute inset-y-0 right-0 grid w-12 place-items-center text-muted hover:text-brand-600" :aria-label="shown ? 'Hide password' : 'Show password'">
            <x-icon name="eye" x-show="! shown" /><x-icon name="eye-off" x-show="shown" x-cloak />
        </button>
    </div>
    @if ($hint)<p class="mt-1.5 text-sm text-muted">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $name }}-error" class="mt-1.5 text-sm text-sale-deep">{{ $message }}</p>@enderror
</div>
