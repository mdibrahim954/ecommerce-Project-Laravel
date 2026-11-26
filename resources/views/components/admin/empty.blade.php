@props(['icon' => 'package'])
<div class="grid place-items-center gap-3 px-6 py-16 text-center text-gray-500 dark:text-gray-400"><x-icon :name="$icon" class="size-10 text-brand-300" /><p>{{ $slot }}</p></div>
