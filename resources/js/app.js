import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import intersect from '@alpinejs/intersect';
import liveChat from './chat';

Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.plugin(intersect);
Alpine.data('liveChat', liveChat);

const shop = window.NShop ?? {};

/** Send a JSON request and surface validation errors as plain messages. */
async function send(method, url, body) {
    let response;

    try {
        response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': shop.csrf,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new Error('No connection. Check your internet and try again.');
    }

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        throw Object.assign(
            new Error(first ?? (response.status === 419 ? 'This page is out of date. Reload and try again.' : 'Something went wrong. Try again.')),
            { status: response.status },
        );
    }

    return data;
}

window.money = (amount) => '৳' + Number(amount).toLocaleString('en-US');

Alpine.store('toast', {
    items: [],
    show(message, tone = 'ok') {
        if (!message) {
            return;
        }

        const id = Date.now() + Math.random();
        this.items.push({ id, message, tone });
        setTimeout(() => this.dismiss(id), tone === 'error' ? 6000 : 3500);
    },
    dismiss(id) {
        this.items = this.items.filter((item) => item.id !== id);
    },
});

Alpine.store('ui', { menu: false, search: false, cart: false, filters: false, bar: false });

Alpine.store('cart', {
    ...(shop.cart ?? { count: 0, items: [], subtotal: 0, discount: 0, coupon: null, total: 0, free_shipping_min: 0 }),
    busy: false,
    couponError: '',
    async call(method, url, body) {
        if (this.busy) {
            return false;
        }

        this.busy = true;

        try {
            const data = await send(method, url, body);
            Object.assign(this, data.cart);
            Alpine.store('toast').show(data.message);

            return true;
        } catch (error) {
            Alpine.store('toast').show(error.message, 'error');

            return false;
        } finally {
            this.busy = false;
        }
    },
    async add(variantId, quantity = 1, openDrawer = true, options = {}) {
        const isAdded = await this.call('POST', shop.routes.cartItems, { variant_id: variantId, quantity, options });

        if (isAdded && openDrawer) {
            Alpine.store('ui').cart = true;
        }

        return isAdded;
    },
    setQuantity(item, quantity) {
        if (quantity < 1 || quantity > item.max) {
            return;
        }

        return this.call('PATCH', `${shop.routes.cartItems}/${item.id}`, { quantity });
    },
    remove(item) {
        return this.call('DELETE', `${shop.routes.cartItems}/${item.id}`);
    },
    async applyCoupon(code) {
        this.couponError = '';

        try {
            const data = await send('POST', shop.routes.coupon, { code });
            Object.assign(this, data.cart);
        } catch (error) {
            this.couponError = error.message;
        }
    },
    removeCoupon() {
        return this.call('DELETE', shop.routes.coupon);
    },
    get toFreeShipping() {
        return Math.max(0, this.free_shipping_min - this.total);
    },
    get freeShippingProgress() {
        return this.free_shipping_min ? Math.min(100, Math.round((this.total / this.free_shipping_min) * 100)) : 0;
    },
});

Alpine.store('wishlist', {
    ids: shop.wishlist ?? [],
    has(id) {
        return this.ids.includes(id);
    },
    async toggle(id, url) {
        if (!shop.signedIn) {
            window.location.href = shop.routes.login;

            return;
        }

        try {
            const data = await send('POST', url);
            this.ids = data.saved ? [...this.ids, id] : this.ids.filter((saved) => saved !== id);
            Alpine.store('toast').show(data.message);
        } catch (error) {
            Alpine.store('toast').show(error.message, 'error');
        }
    },
});

/** Home slider: advances on its own, pauses on hover, focus and reduced motion. */
Alpine.data('slider', (count) => ({
    current: 0,
    paused: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    timer: null,
    touchX: 0,
    init() {
        this.timer = setInterval(() => {
            if (!this.paused && !document.hidden) {
                this.next();
            }
        }, 6000);
    },
    destroy() {
        clearInterval(this.timer);
    },
    next() {
        this.current = (this.current + 1) % count;
    },
    previous() {
        this.current = (this.current - 1 + count) % count;
    },
    swipe(endX) {
        if (Math.abs(endX - this.touchX) > 40) {
            endX < this.touchX ? this.next() : this.previous();
        }
    },
}));

/** Product page: options, variations, gallery and quantity. */
Alpine.data('productPage', (variants, images, groups, wanted = {}) => ({
    variants,
    images,
    groups,
    selected: {},
    image: 0,
    zoom: false,
    quantity: 1,
    tab: 'description',
    showBar: false,
    init() {
        const asked = {};
        groups.forEach((group) => {
            const value = group.values.find((option) => option.slug === wanted[group.slug]);

            if (value) {
                asked[group.id] = value.id;
            }
        });

        const start =
            variants.find((variant) => variant.stock > 0 && Object.keys(asked).length && this.fits(variant, asked)) ??
            variants.find((variant) => variant.is_default && variant.stock > 0) ??
            variants.find((variant) => variant.stock > 0) ??
            variants[0];
        groups.forEach((group) => (this.selected[group.id] = start?.options[group.id] ?? asked[group.id] ?? group.values[0].id));
        this.showPhoto();
    },
    /** A variation without a value for an attribute accepts any value. */
    fits(variant, choice) {
        return Object.entries(choice).every(([attribute, value]) => (variant.options[attribute] ?? value) === value);
    },
    get variant() {
        const matches = this.variants.filter((variant) => this.fits(variant, this.selected));

        return matches.sort((first, second) => Object.keys(second.options).length - Object.keys(first.options).length)[0] ?? null;
    },
    get stock() {
        return this.variant?.stock ?? 0;
    },
    get limit() {
        return Math.min(10, this.stock);
    },
    get chosenLabel() {
        return this.groups.map((group) => this.chosenName(group.id)).filter(Boolean).join(', ');
    },
    chosenName(attribute) {
        return this.groups.find((group) => group.id === attribute)?.values.find((value) => value.id === this.selected[attribute])?.name ?? '';
    },
    /** Some variation in stock has this value. */
    isOffered(attribute, value) {
        return this.variants.some((variant) => variant.stock > 0 && this.fits(variant, { [attribute]: value }));
    },
    /** It is in stock together with the other choices. */
    isAvailable(attribute, value) {
        return this.variants.some((variant) => variant.stock > 0 && this.fits(variant, { ...this.selected, [attribute]: value }));
    },
    pick(attribute, value) {
        this.selected = { ...this.selected, [attribute]: value };

        if (this.stock < 1) {
            const closest = this.variants.find((variant) => variant.stock > 0 && this.fits(variant, { [attribute]: value }));

            if (closest) {
                this.selected = { ...this.selected, ...closest.options, [attribute]: value };
            }
        }

        this.quantity = 1;
        this.showPhoto();
    },
    showPhoto() {
        if (this.variant?.image !== null && this.variant?.image !== undefined) {
            this.image = this.variant.image;
        }
    },
    step(by) {
        this.quantity = Math.min(Math.max(1, this.quantity + by), Math.max(1, this.limit));
    },
    move(by) {
        this.image = (this.image + by + this.images.length) % this.images.length;
    },
    addToCart() {
        return Alpine.store('cart').add(this.variant.id, this.quantity, true, this.selected);
    },
    async buyNow() {
        if (await Alpine.store('cart').add(this.variant.id, this.quantity, false, this.selected)) {
            window.location.href = shop.routes.checkout;
        }
    },
}));

/** Search overlay suggestions. */
Alpine.data('searchBox', () => ({
    query: '',
    results: [],
    loading: false,
    searched: '',
    async suggest() {
        const query = this.query.trim();

        if (query.length < 2) {
            this.results = [];
            this.searched = '';

            return;
        }

        this.loading = true;

        try {
            const results = await send('GET', `${shop.routes.suggest}?q=${encodeURIComponent(query)}`);

            if (query === this.query.trim()) {
                this.results = results;
                this.searched = query;
            }
        } catch {
            this.results = [];
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.data('checkout', (config) => ({
    ...config,
    get shipping() {
        if (this.freeFrom > 0 && this.amount >= this.freeFrom) {
            return 0;
        }

        return this.district === this.insideDistrict ? this.insideRate : this.outsideRate;
    },
    get total() {
        return this.amount + this.shipping;
    },
    useAddress(address) {
        Object.assign(this, address);
    },
}));

window.Alpine = Alpine;
Alpine.start();
