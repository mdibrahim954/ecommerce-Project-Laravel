@props(['action', 'title', 'message' => 'This cannot be undone.', 'label' => 'Delete'])
<div x-data class="inline-block">
    <button type="button" class="icon-btn hover:text-red-600!" @click="$refs.dialog.showModal()" aria-label="{{ $title }}" title="{{ $label }}"><x-icon name="trash" class="size-[18px]" /></button>
    <dialog x-ref="dialog" class="m-auto w-full max-w-sm rounded-2xl bg-white p-6 text-left whitespace-normal text-gray-700 backdrop:bg-gray-900/50 dark:bg-gray-900 dark:text-gray-300" @click.self="$refs.dialog.close()">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="mt-2">{{ $message }}</p>
        <form method="POST" action="{{ $action }}" class="mt-6 flex justify-end gap-2">@csrf @method('DELETE')<button type="button" class="btn btn-outline" @click="$refs.dialog.close()">Cancel</button><button class="btn btn-danger">{{ $label }}</button></form>
    </dialog>
</div>
