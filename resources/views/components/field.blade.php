@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'bag' => 'default'])
@php($error = $errors->getBag($bag)->first($name))
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="field-label">{{ $label }}@unless ($required) <span class="font-normal text-muted">(optional)</span>@endunless</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="4" @required($required) @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif {{ $attributes->except('class') }} class="field">{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @unless (in_array($type, ['password', 'file'], true)) value="{{ old($name, $value) }}" @endunless @required($required) @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif {{ $attributes->except('class') }} @class(['field', 'border-sale!' => $error])>
    @endif
    @if ($hint)<p class="mt-1.5 text-sm text-muted">{{ $hint }}</p>@endif
    @if ($error)<p id="{{ $name }}-error" class="mt-1.5 text-sm text-sale-deep">{{ $error }}</p>@endif
</div>
