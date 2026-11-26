import { addNew, chime, pieces, request, time } from './chat-shared';

/** Visitor side of the live chat. */
export default (config) => ({
    open: false,
    enabled: true,
    online: false,
    conversation: null,
    messages: [],
    unread: 0,
    teaser: null,
    draft: '',
    image: null,
    preview: null,
    details: { name: '', email: '', phone: '' },
    sending: false,
    loaded: false,
    error: '',
    timer: null,
    typingSentAt: 0,
    pieces,
    time,
    init() {
        this.visit(true);
        document.addEventListener('visibilitychange', () => !document.hidden && this.tick());
        window.addEventListener('open-chat', () => this.show());

        if (new URLSearchParams(window.location.search).get('chat') === 'open') {
            this.show();
        }
    },
    get lastId() {
        return this.messages.at(-1)?.id ?? 0;
    },
    get needsDetails() {
        return !config.signedIn && this.loaded && !this.conversation;
    },
    schedule() {
        clearTimeout(this.timer);
        const delay = this.open ? (document.hidden ? 15000 : 3000) : this.conversation || this.unread ? 15000 : 30000;
        this.timer = setTimeout(() => this.tick(), delay);
    },
    async tick() {
        clearTimeout(this.timer);
        await (this.open ? this.load() : this.visit(false));
    },
    async visit(isNewPage) {
        try {
            const data = await request('POST', config.routes.visit, { url: window.location.href, title: document.title, referrer: isNewPage ? document.referrer : null, is_new_page: isNewPage }, config.csrf);
            this.enabled = data.enabled;
            this.online = data.online ?? false;

            if (data.unread > this.unread && !this.open) {
                await this.load(false);
                this.teaser = this.messages.filter((message) => message.sender === 'staff').at(-1) ?? null;
                chime();
            }

            this.unread = data.unread ?? 0;
        } catch {
            /* The next visit tries again. */
        }

        this.schedule();
    },
    async load(seen = true) {
        try {
            const data = await request('GET', `${config.routes.state}?after=${this.lastId}&seen=${seen && !document.hidden ? 1 : 0}`, undefined, config.csrf);
            this.take(data);
            this.loaded = true;
        } catch (error) {
            if (error.status === 403) {
                this.enabled = false;
            }
        }

        if (seen) {
            this.schedule();
        }
    },
    take(data) {
        const isNearEnd = this.isNearEnd();
        this.online = data.online;
        this.conversation = data.conversation;
        const fresh = addNew(this.messages, data.messages ?? []);

        if (fresh.some((message) => message.sender === 'staff') && this.open && this.loaded) {
            chime();
        }

        if (this.open) {
            this.unread = 0;

            if (fresh.length && isNearEnd) {
                this.toEnd();
            }
        }
    },
    async show() {
        this.open = true;
        this.teaser = null;
        this.unread = 0;
        await this.load();
        this.toEnd();
        this.$nextTick(() => this.$refs.draft?.focus());
    },
    hide() {
        this.open = false;
        this.schedule();
        this.$nextTick(() => this.$refs.launcher?.focus());
    },
    isNearEnd() {
        const list = this.$refs.list;

        return !list || list.scrollHeight - list.scrollTop - list.clientHeight < 120;
    },
    toEnd() {
        this.$nextTick(() => this.$refs.list && (this.$refs.list.scrollTop = this.$refs.list.scrollHeight));
    },
    pick(event) {
        const file = event.target.files[0];
        event.target.value = '';

        if (!file) {
            return;
        }

        if (file.size > 4 * 1024 * 1024) {
            this.error = 'Photos can be up to 4 MB.';

            return;
        }

        this.image = file;
        this.preview = URL.createObjectURL(file);
    },
    clearImage() {
        if (this.preview) {
            URL.revokeObjectURL(this.preview);
        }

        this.image = null;
        this.preview = null;
    },
    typing() {
        if (this.conversation && Date.now() - this.typingSentAt > 3000) {
            this.typingSentAt = Date.now();
            request('POST', config.routes.typing, {}, config.csrf).catch(() => {});
        }
    },
    async send() {
        if (this.sending || (!this.draft.trim() && !this.image)) {
            return;
        }

        this.sending = true;
        this.error = '';
        const form = new FormData();
        form.append('after', this.lastId);

        if (this.draft.trim()) {
            form.append('body', this.draft.trim());
        }

        if (this.image) {
            form.append('image', this.image);
        }

        if (this.needsDetails) {
            Object.entries(this.details).forEach(([key, value]) => value && form.append(key, value));
        }

        try {
            this.take(await request('POST', config.routes.messages, form, config.csrf));
            this.draft = '';
            this.clearImage();
            this.toEnd();
        } catch (error) {
            this.error = error.message;
        } finally {
            this.sending = false;
            this.$nextTick(() => this.$refs.draft?.focus());
        }
    },
    async end() {
        try {
            this.take(await request('POST', config.routes.close, { after: this.lastId }, config.csrf));
            this.toEnd();
        } catch (error) {
            this.error = error.message;
        }
    },
    async rate(rating) {
        this.conversation.rating = rating;
        await request('POST', config.routes.rate, { rating }, config.csrf).catch((error) => (this.error = error.message));
    },
});
