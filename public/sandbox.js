const form = document.querySelector('#console');
const code = document.querySelector('#code');
const button = form.querySelector('[type="submit"]');
const status = document.querySelector('#status');
const notice = document.querySelector('#notice');
const result = document.querySelector('#result');
const count = document.querySelector('#count');

function showStatus(message, style = '') {
    status.textContent = message;
    status.className = ['status', style].filter(Boolean).join(' ');
}

function updateCount() {
    const length = Array.from(code.value).length;
    count.textContent = `${length.toLocaleString('ru-RU')} / 10 000`;
    code.setCustomValidity(length > 10000 ? 'Сократите код до 10 000 символов.' : '');
}

code.addEventListener('input', updateCount);
code.addEventListener('keydown', (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key === 'Enter' && !button.disabled) {
        event.preventDefault();
        form.requestSubmit();
    }
});
updateCount();

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (button.disabled) return;
    button.disabled = true;
    result.hidden = true;
    notice.hidden = true;
    showStatus('Выполняется…');

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({code: code.value}),
        });
        if (response.status === 419 || response.status === 401) {
            throw new Error('Сессия истекла. Обновите страницу и войдите снова.');
        }
        if (response.status === 429) {
            throw new Error('Слишком много запусков. Повторите через минуту.');
        }
        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.errors?.code?.[0] ?? data.message ?? 'Ошибка выполнения запроса.');
        }

        document.querySelector('#stdout').textContent = data.stdout || '—';
        document.querySelector('#stderr').textContent = data.stderr || '—';
        document.querySelector('#exit-code').textContent = data.exitCode;
        document.querySelector('#duration').textContent = `${data.durationMs} мс`;
        if (data.timedOut) {
            showStatus('Тайм-аут', 'bad');
        } else if (data.exitCode === 0) {
            showStatus('Успешно', 'good');
        } else {
            showStatus('Ошибка PHP', 'bad');
        }
        result.hidden = false;
    } catch (error) {
        const fallback = 'Не удалось получить результат. Проверьте соединение и повторите запуск.';
        notice.textContent = error instanceof TypeError || error instanceof SyntaxError ? fallback : error.message;
        notice.hidden = false;
        showStatus('Ошибка запроса', 'bad');
    } finally {
        button.disabled = false;
    }
});
