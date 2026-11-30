import * as Y from 'yjs';

const editor = document.querySelector('#code');
const create = document.querySelector('#create-room');
const room = document.querySelector('#shared-room');
const status = document.querySelector('#collaboration-status');
const csrf = document.querySelector('meta[name="csrf-token"]').content;

function encode(update) {
    let binary = '';
    for (const byte of update) binary += String.fromCharCode(byte);
    return btoa(binary);
}

function decode(value) {
    return Uint8Array.from(atob(value), (character) => character.charCodeAt(0));
}

async function request(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify(body),
    });

    if (response.status === 401 || response.status === 419) {
        throw new Error('Сессия истекла. Откройте комнату в новой вкладке и войдите.');
    }
    if (response.status === 422) {
        throw new Error('Состояние комнаты слишком велико или повреждено.');
    }
    if (!response.ok && response.status !== 409) {
        throw new Error('Связь с комнатой прервалась. Повторяем подключение…');
    }

    return { data: await response.json(), conflict: response.status === 409 };
}

function changeRange(before, after) {
    const oldChars = Array.from(before);
    const newChars = Array.from(after);
    let start = 0;
    let suffix = 0;
    while (start < oldChars.length && oldChars[start] === newChars[start]) start++;
    while (suffix < oldChars.length - start && suffix < newChars.length - start
        && oldChars[oldChars.length - 1 - suffix] === newChars[newChars.length - 1 - suffix]) {
        suffix++;
    }

    return {
        start: oldChars.slice(0, start).join('').length,
        removed: oldChars.slice(start, oldChars.length - suffix).join('').length,
        inserted: newChars.slice(start, newChars.length - suffix).join(''),
    };
}

function wireCreation() {
    create.hidden = false;
    create.addEventListener('click', async () => {
        if (!editor.reportValidity()) return;
        const document = new Y.Doc();
        document.getText('code').insert(0, editor.value);
        create.disabled = true;

        try {
            const { data } = await request(create.dataset.url, {
                state: encode(Y.encodeStateAsUpdate(document)),
            });
            window.location.assign(data.url);
        } catch (error) {
            status.textContent = error.message;
            create.disabled = false;
        } finally {
            document.destroy();
        }
    });
}

function wireRoom() {
    const shared = new Y.Doc();
    const text = shared.getText('code');
    const output = room.querySelector('#room-link');
    const copy = room.querySelector('#copy-room-link');
    let revision = -1;
    let edited = 0;
    let saved = 0;
    let timer;
    let inFlight = false;
    let composing = false;

    function schedule(delay) {
        clearTimeout(timer);
        timer = setTimeout(sync, delay);
    }

    function edit() {
        const previous = text.toString();
        if (editor.value === previous) return;
        const { start, removed, inserted } = changeRange(previous, editor.value);
        shared.transact(() => {
            if (removed) text.delete(start, removed);
            if (inserted) text.insert(start, inserted);
        });
        edited++;
        status.textContent = 'Сохранение…';
        schedule(120);
    }

    function merge(state) {
        if (state === null) return;
        const start = Y.createRelativePositionFromTypeIndex(text, editor.selectionStart);
        const end = Y.createRelativePositionFromTypeIndex(text, editor.selectionEnd);
        const direction = editor.selectionDirection;
        Y.applyUpdate(shared, decode(state));

        const value = text.toString();
        if (editor.value === value) return;
        editor.value = value;
        editor.setSelectionRange(
            Y.createAbsolutePositionFromRelativePosition(start, shared)?.index ?? 0,
            Y.createAbsolutePositionFromRelativePosition(end, shared)?.index ?? 0,
            direction,
        );
        editor.dispatchEvent(new Event('input'));
    }

    async function sync() {
        if (inFlight || composing) return;

        const sent = edited;
        const writing = sent !== saved;
        const body = { revision };
        if (writing) body.state = encode(Y.encodeStateAsUpdate(shared));

        let next = window.document.hidden ? 2500 : 900;
        inFlight = true;
        try {
            const { data, conflict } = await request(room.dataset.syncUrl, body);
            // A composition keeps the browser's in-progress text until compositionend.
            if (composing) return;
            merge(data.state);
            revision = data.revision;
            if (writing && !conflict) saved = sent;
            editor.readOnly = false;
            status.textContent = edited === saved ? 'Синхронизировано' : 'Сохранение…';
            if (edited !== saved) next = 120;
        } catch (error) {
            status.textContent = error instanceof TypeError
                ? 'Связь с комнатой прервалась. Повторяем подключение…'
                : error.message;
            next = 3000;
        } finally {
            inFlight = false;
            schedule(next);
        }
    }

    editor.addEventListener('input', () => {
        if (!composing) edit();
    });
    editor.addEventListener('compositionstart', () => { composing = true; });
    editor.addEventListener('compositionend', () => {
        composing = false;
        edit();
        schedule(120);
    });
    window.addEventListener('beforeunload', (event) => {
        if (edited === saved) return;
        event.preventDefault();
        event.returnValue = '';
    });
    window.document.addEventListener('visibilitychange', () => {
        if (!window.document.hidden) schedule(0);
    });

    copy.hidden = false;
    copy.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(output.value);
            copy.textContent = 'Ссылка скопирована';
        } catch {
            output.focus();
            output.select();
        }
    });

    schedule(0);
}

if (create) wireCreation();
if (room) wireRoom();
