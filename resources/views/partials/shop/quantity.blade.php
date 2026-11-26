<div class="inline-flex items-center rounded border border-line">
    <button type="button" class="grid size-9 place-items-center disabled:opacity-35" @click="$store.cart.setQuantity(item, item.quantity - 1)" :disabled="item.quantity <= 1 || $store.cart.busy" :aria-label="`One less ${item.name}`"><x-icon name="minus" class="size-4" /></button>
    <span class="min-w-8 text-center text-sm font-medium" x-text="item.quantity"></span>
    <button type="button" class="grid size-9 place-items-center disabled:opacity-35" @click="$store.cart.setQuantity(item, item.quantity + 1)" :disabled="item.quantity >= item.max || $store.cart.busy" :aria-label="`One more ${item.name}`"><x-icon name="plus" class="size-4" /></button>
</div>
