let nextKey = 0;
const newKey = (prefix) => `${prefix}new${Date.now().toString(36)}${nextKey++}`;
const LIMIT = 200;

/** Attributes and variations on the admin product form. */
export default (editor) => ({
    type: editor.type,
    tab: 'general',
    price: null,
    shared: editor.shared,
    images: editor.images,
    simple: { ...editor.simple },
    attributes: editor.attributes.map((attribute) => ({ ...attribute, values: [...attribute.values], draft: '' })),
    variants: [],
    bulk: '',
    bulkValue: '',
    message: '',
    init() {
        this.variants = editor.variants.map((variant) => this.withDefaults(variant));
        this.price = document.getElementById('price')?.value || null;
        this.$watch('type', (type) => type === 'variable' && this.attributes.forEach((attribute) => (attribute.is_variation ||= attribute.values.length > 1)));
    },
    get activeTab() {
        return (this.tab === 'inventory' && this.type !== 'simple') || (this.tab === 'variations' && this.type !== 'variable') ? 'general' : this.tab;
    },
    get unusedShared() {
        return this.shared.filter((option) => !this.attributes.some((attribute) => attribute.id === option.id));
    },
    get variationAttributes() {
        return this.attributes.filter((attribute) => attribute.is_variation && attribute.values.length);
    },
    withDefaults(variant) {
        const options = {};
        this.attributes.forEach((attribute) => (options[attribute.key] = variant.options?.[attribute.key] ?? ''));

        return { id: null, sku: '', price: null, sale_price: null, manage_stock: true, stock: 0, is_active: true, is_default: false, image_id: null, description: null, weight: null, ...variant, options, open: variant.open ?? false, preview: null };
    },
    addShared(id) {
        const option = this.shared.find((item) => item.id === Number(id));

        if (option) {
            this.attach({ key: newKey('a'), id: option.id, name: option.name, type: option.type, shared: true, values: [] });
        }
    },
    addOwn() {
        this.attach({ key: newKey('a'), id: null, name: '', type: 'button', shared: false, values: [] });
    },
    attach(attribute) {
        this.attributes.push({ ...attribute, is_variation: this.type === 'variable', is_visible: true, draft: '' });
        this.variants.forEach((variant) => (variant.options[attribute.key] = ''));
    },
    moveAttribute(index, by) {
        const [attribute] = this.attributes.splice(index, 1);
        this.attributes.splice(index + by, 0, attribute);
    },
    removeAttribute(index) {
        const [attribute] = this.attributes.splice(index, 1);
        this.variants.forEach((variant) => delete variant.options[attribute.key]);
        this.dropRepeats();
    },
    unusedValues(attribute) {
        const used = attribute.values.map((value) => value.toLowerCase());

        return (this.shared.find((option) => option.id === attribute.id)?.values ?? []).filter((value) => !used.includes(value.toLowerCase()));
    },
    addValues(attribute) {
        const known = this.shared.find((option) => option.id === attribute.id)?.values ?? [];

        attribute.draft
            .split(/[,|]/)
            .map((value) => value.trim().slice(0, 60))
            .filter(Boolean)
            .forEach((value) => {
                const name = known.find((option) => option.toLowerCase() === value.toLowerCase()) ?? value;

                if (!attribute.values.some((existing) => existing.toLowerCase() === name.toLowerCase())) {
                    attribute.values.push(name);
                }
            });
        attribute.draft = '';
    },
    removeValue(attribute, value) {
        attribute.values = attribute.values.filter((existing) => existing !== value);
        this.variants = this.variants.filter((variant) => variant.options[attribute.key] !== value);
    },
    signature(variant) {
        return this.variationAttributes.map((attribute) => variant.options[attribute.key] ?? '').join('|').toLowerCase();
    },
    dropRepeats() {
        const seen = new Set();
        this.variants = this.variants.filter((variant) => !seen.has(this.signature(variant)) && seen.add(this.signature(variant)));
    },
    /** Every combination that does not exist yet, like "Create variations from all attributes". */
    generate() {
        const combinations = this.variationAttributes.reduce((rows, attribute) => rows.flatMap((row) => attribute.values.map((value) => ({ ...row, [attribute.key]: value }))), [{}]);
        const existing = new Set(this.variants.map((variant) => this.signature(variant)));
        const missing = combinations.filter((options) => !existing.has(this.signature({ options })));
        const room = Math.max(0, LIMIT - this.variants.length);
        missing.slice(0, room).forEach((options) => this.addVariant(options, false));
        this.message = missing.length === 0 ? 'Every combination already exists.' : missing.length > room ? `${room} added. A product can have up to ${LIMIT} variations.` : `${missing.length} variations added. Set their prices and stock, then save the product.`;
    },
    addVariant(options = {}, open = true) {
        if (this.variants.length >= LIMIT) {
            this.message = `A product can have up to ${LIMIT} variations.`;

            return;
        }

        this.variants.push(this.withDefaults({ key: newKey('v'), options, open }));
    },
    get bulkNeedsNumber() {
        return ['price', 'increase', 'sale', 'stock', 'weight'].includes(this.bulk);
    },
    get bulkLabel() {
        return { price: 'Regular price for every variation (৳)', increase: 'Change regular prices by percent, such as 10 or -5', sale: 'Percent off the regular price', 'clear-sale': 'Remove the sale price from every variation?', stock: 'Stock for every variation', weight: 'Weight for every variation (grams)', enable: 'Enable every variation?', disable: 'Disable every variation?', delete: 'Delete every variation? Nothing is final until you save the product.' }[this.bulk] ?? '';
    },
    openBulk(action) {
        this.bulk = action;
        this.bulkValue = '';
        this.message = '';
    },
    applyBulk() {
        const number = Number(this.bulkValue);

        if (this.bulkNeedsNumber && (this.bulkValue === '' || Number.isNaN(number))) {
            return;
        }

        const regular = (variant) => Number(variant.price || this.price || 0);
        const actions = {
            price: (variant) => (variant.price = Math.max(1, Math.round(number))),
            increase: (variant) => regular(variant) && (variant.price = Math.max(1, Math.round(regular(variant) * (1 + number / 100)))),
            sale: (variant) => regular(variant) && number > 0 && number < 100 && (variant.sale_price = Math.max(1, Math.round(regular(variant) * (1 - number / 100)))),
            'clear-sale': (variant) => (variant.sale_price = null),
            stock: (variant) => Object.assign(variant, { manage_stock: true, stock: Math.max(0, Math.round(number)) }),
            weight: (variant) => (variant.weight = Math.max(0, Math.round(number))),
            enable: (variant) => (variant.is_active = true),
            disable: (variant) => (variant.is_active = false),
        };

        if (this.bulk === 'delete') {
            this.variants = [];
        } else {
            this.variants.forEach(actions[this.bulk]);
        }

        this.bulk = '';
        this.message = 'Applied. Save the product to keep the change.';
    },
    pickFile(variant, event) {
        this.clearPreview(variant);
        const file = event.target.files[0];

        if (file) {
            variant.preview = URL.createObjectURL(file);
        }
    },
    clearFile(variant) {
        this.clearPreview(variant);
        const input = document.getElementById(`file-${variant.key}`);

        if (input) {
            input.value = '';
        }
    },
    clearPreview(variant) {
        if (variant.preview) {
            URL.revokeObjectURL(variant.preview);
            variant.preview = null;
        }
    },
    imageOf(variant) {
        return variant.preview ?? this.images.find((image) => image.id === variant.image_id)?.url ?? null;
    },
    summaryOf(variant) {
        const price = variant.sale_price || variant.price || this.price;
        const stock = !variant.is_active ? 'Disabled' : variant.manage_stock ? `${variant.stock || 0} in stock` : 'Always in stock';

        return `${price ? '৳' + Number(price).toLocaleString('en-US') + ', ' : ''}${stock}${variant.is_default ? ', default' : ''}`;
    },
    attributeRows() {
        return this.attributes.map(({ key, id, name, type, values, is_variation, is_visible }) => ({ key, id, name, type, values, is_variation, is_visible }));
    },
    variantRows() {
        return this.type === 'variable' ? this.variants.map(({ open, preview, ...variant }) => variant) : [];
    },
});
