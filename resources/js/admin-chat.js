import { addNew, ago, chime, pieces, request, time } from './chat-shared';

const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

/** Unread badge, sound and desktop alert on every admin page. */
export const chatAlert = {
    unread: 0,
    online: 0,
    latest: null,
    title: document.title,
    permission: 'Notification' in window ? Notification.permission : 'unsupported',
    start(url) {
        const check = async () => {
            try {
                const data = await request('GET', url, undefined, csrf());

                if (this.latest !== null && data.latest > this.latest) {
                    chime();
                    this.notify();
                }

                this.latest = data.latest;
                this.unread = data.unread;
                this.online = data.online;
                document.title = (data.unread ? `(${data.unread}) ` : '') + this.title;
            } catch {
                /* Checked again shortly. */
            }

            setTimeout(check, document.hidden ? 20000 : 10000);
        };

        check();
    },
    notify() {
        if (document.hidden && this.permission === 'granted') {
            const alert = new Notification('New chat message', { body: 'A visitor is waiting for a reply.', tag: 'chat', icon: '/images/icon-192.png' });
            alert.onclick = () => window.focus();
        }
    },
    async allow() {
        this.permission = await Notification.requestPermission();
    },
};

export const chatInbox = (config) => ({
    filter: 'open',
    query: '',
    list: [],
    counts: { open: 0, mine: 0, unassigned: 0, closed: 0 },
    current: config.selected,
    thread: null,
    messages: [],
    pane: config.selected ? 'thread' : 'list',
    draft: '',
    isNote: false,
    image: null,
    preview: null,
    sending: false,
    error: '',
    away: config.away,
    loading: true,
    timer: null,
    typingSentAt: 0,
    editing: false,
    pieces,
    time,
    ago,
    init() {
        this.poll();
        document.addEventListener('visibilitychange', () => !document.hidden && this.poll());
        this.$watch('filter', () => this.poll());
    },
    get lastId() {
        return this.messages.at(-1)?.id ?? 0;
    },
    get suggestions() {
        if (!this.draft.startsWith('/')) {
            return [];
        }

        const typed = this.draft.slice(1).toLowerCase();

        return config.replies.filter((reply) => reply.shortcut.includes(typed) || reply.body.toLowerCase().includes(typed)).slice(0, 6);
    },
    async poll() {
        clearTimeout(this.timer);
        const asked = this.current;
        const params = new URLSearchParams({ filter: this.filter, q: this.query, after: this.lastId, seen: document.hidden ? 0 : 1 });

        if (asked) {
            params.set('conversation', asked);
        }

        try {
            const data = await request('GET', `${config.base}/poll?${params}`, undefined, csrf());
            this.list = data.conversations;
            this.counts = data.counts;
            this.error = this.error === 'No connection. Trying again.' ? '' : this.error;

            if (asked === this.current && data.thread) {
                this.take(data.thread);
            }
        } catch (error) {
            this.error = error.message;
        }

        this.loading = false;
        this.timer = setTimeout(() => this.poll(), document.hidden ? 12000 : 3000);
    },
    take(thread) {
        const isFirst = this.messages.length === 0;
        const isNearEnd = this.isNearEnd();

        if (!this.editing) {
            this.thread = thread;
        }

        const fresh = addNew(this.messages, thread.messages);

        if (!isFirst && fresh.some((message) => message.sender === 'visitor')) {
            chime();
        }

        if (fresh.length && (isFirst || isNearEnd)) {
            this.toEnd();
        }
    },
    select(id) {
        this.pane = 'thread';

        if (this.current === id) {
            return;
        }

        this.current = id;
        this.thread = null;
        this.messages = [];
        this.draft = '';
        this.editing = false;
        this.error = '';
        this.clearImage();
        window.history.replaceState({}, '', `${config.base}/${id}`);
        this.poll();
    },
    isNearEnd() {
        const list = document.getElementById('chat-thread');

        return !list || list.scrollHeight - list.scrollTop - list.clientHeight < 160;
    },
    toEnd() {
        this.$nextTick(() => {
            const list = document.getElementById('chat-thread');

            if (list) {
                list.scrollTop = list.scrollHeight;
            }
        });
    },
    pick(event) {
        const file = event.target.files[0];
        event.target.value = '';

        if (file && file.size <= 4 * 1024 * 1024) {
            this.image = file;
            this.preview = URL.createObjectURL(file);
        } else if (file) {
            this.error = 'Photos can be up to 4 MB.';
        }
    },
    clearImage() {
        if (this.preview) {
            URL.revokeObjectURL(this.preview);
        }

        this.image = null;
        this.preview = null;
    },
    use(reply) {
        this.draft = reply.body.replaceAll('{name}', this.thread?.name ?? '');
        this.$nextTick(() => document.getElementById('reply')?.focus());
    },
    typing() {
        if (!this.isNote && !this.draft.startsWith('/') && this.current && Date.now() - this.typingSentAt > 3000) {
            this.typingSentAt = Date.now();
            request('POST', `${config.base}/${this.current}/typing`, {}, csrf()).catch(() => {});
        }
    },
    enter() {
        if (this.suggestions.length) {
            this.use(this.suggestions[0]);

            return;
        }

        this.send();
    },
    async send() {
        if (this.sending || (!this.draft.trim() && !this.image)) {
            return;
        }

        this.sending = true;
        this.error = '';
        const form = new FormData();
        form.append('after', this.lastId);
        form.append('note', this.isNote ? 1 : 0);

        if (this.draft.trim()) {
            form.append('body', this.draft.trim());
        }

        if (this.image && !this.isNote) {
            form.append('image', this.image);
        }

        const target = this.current;

        try {
            const thread = await request('POST', `${config.base}/${target}/messages`, form, csrf());

            if (target === this.current) {
                this.draft = '';
                this.clearImage();
                this.take(thread);
                this.toEnd();
            }
        } catch (error) {
            this.error = error.message;
        } finally {
            this.sending = false;
            this.$nextTick(() => document.getElementById('reply')?.focus());
        }
    },
    async change(values, path = '') {
        try {
            const thread = await request('PATCH', `${config.base}/${this.current}${path}`, { ...values, after: this.lastId }, csrf());
            this.editing = false;
            this.take(thread);
            this.poll();
        } catch (error) {
            this.error = error.message;
        }
    },
    async setAway(away) {
        this.away = away;
        await request('POST', `${config.base}/availability`, { away }, csrf()).catch((error) => (this.error = error.message));
    },
    initials(name) {
        return (name ?? '?').split(/\s+/).slice(0, 2).map((word) => word[0] ?? '').join('').toUpperCase();
    },
});

export const chatVisitors = (url) => ({
    visitors: [],
    loaded: false,
    writingTo: null,
    body: '',
    ago,
    init() {
        this.poll();
    },
    async poll() {
        try {
            this.visitors = (await request('GET', url, undefined, csrf())).visitors;
        } catch {
            /* Tried again below. */
        }

        this.loaded = true;
        setTimeout(() => this.poll(), document.hidden ? 20000 : 5000);
    },
});
