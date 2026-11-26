/** Pieces used by both the visitor widget and the staff inbox. */

export async function request(method, url, body, csrf) {
    const isForm = body instanceof FormData;
    let response;

    try {
        response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf,
                ...(isForm ? {} : { 'Content-Type': 'application/json' }),
            },
            body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
        });
    } catch {
        throw Object.assign(new Error('No connection. Trying again.'), { status: 0 });
    }

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        const text = { 419: 'This page is out of date. Reload to keep chatting.', 429: 'Too many messages at once. Wait a moment.', 403: data.message, 401: 'Sign in again to continue.' }[response.status];
        throw Object.assign(new Error(first ?? text ?? 'Something went wrong. Try again.'), { status: response.status, fields: data.errors ?? {} });
    }

    return data;
}

/** Split text into plain pieces and safe links; rendered with x-text, never as HTML. */
export function pieces(text) {
    return String(text ?? '')
        .split(/(https?:\/\/[^\s<>"]+)/g)
        .filter(Boolean)
        .map((piece) => ({ text: piece, href: /^https?:\/\//.test(piece) ? piece : null }));
}

export const time = (iso) => new Date(iso).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });

export function ago(iso) {
    if (!iso) {
        return '';
    }

    const seconds = Math.max(0, (Date.now() - new Date(iso)) / 1000);

    if (seconds < 60) {
        return 'now';
    }

    if (seconds < 3600) {
        return `${Math.floor(seconds / 60)} min`;
    }

    return seconds < 86400 ? `${Math.floor(seconds / 3600)} h` : new Date(iso).toLocaleDateString([], { day: 'numeric', month: 'short' });
}

let audio = null;

/** A short two-note chime; browsers stay silent until the person has interacted with the page. */
export function chime() {
    try {
        audio ??= new AudioContext();

        if (audio.state !== 'running') {
            audio.resume();
        }

        [660, 880].forEach((frequency, index) => {
            const tone = audio.createOscillator();
            const volume = audio.createGain();
            const start = audio.currentTime + index * 0.14;
            tone.frequency.value = frequency;
            volume.gain.setValueAtTime(0.0001, start);
            volume.gain.exponentialRampToValueAtTime(0.12, start + 0.02);
            volume.gain.exponentialRampToValueAtTime(0.0001, start + 0.28);
            tone.connect(volume).connect(audio.destination);
            tone.start(start);
            tone.stop(start + 0.3);
        });
    } catch {
        /* No sound is fine. */
    }
}

export function addNew(list, incoming) {
    const known = new Set(list.map((message) => message.id));
    const fresh = incoming.filter((message) => !known.has(message.id));
    list.push(...fresh);
    list.sort((first, second) => first.id - second.id);

    return fresh;
}
