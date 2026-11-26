@props(['name', 'label', 'checked' => false, 'hint' => null])
<label class="flex cursor-pointer items-start gap-3">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old('_token') ? old($name) : $checked) class="peer sr-only">
    <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-gray-200 transition-colors peer-checked:bg-brand-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5 dark:bg-gray-700"></span>
    <span><span class="block font-medium text-gray-700 dark:text-gray-300">{{ $label }}</span>@if ($hint)<span class="text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span>@endif</span>
</label>
