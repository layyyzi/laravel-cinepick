import { validQuery, pickMovie, readHistory, escapeHtml as escape } from './demo-core.mjs';

const data = JSON.parse(document.getElementById('cinepick-data').textContent);
const form = document.querySelector('form');
const resultPanel = document.getElementById('result');
const historyPanel = document.getElementById('history');
const historyHeading = historyPanel.querySelector('.history-heading').outerHTML;
const storageKey = 'cinepick.demo.history.v1';
let history = [];
let storageAvailable = true;

function storageWarning() {
    const warning = document.getElementById('storage-message');
    warning.hidden = false;
    warning.textContent = 'Браузер не дозволяє зберегти історію. Підбір працює, але записи зникнуть після оновлення сторінки.';
}

try {
    history = readHistory(localStorage.getItem(storageKey), data);
} catch {
    storageAvailable = false;
    storageWarning();
}

function dateLabel(value) {
    const date = new Date(value);
    return `${String(date.getDate()).padStart(2, '0')}.${String(date.getMonth() + 1).padStart(2, '0')} · ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
}

function renderHistory() {
    historyPanel.innerHTML = historyHeading;
    historyPanel.querySelector('.history-count').textContent = `${Math.min(history.length, 10)}/10`;
    if (!history.length) {
        const empty = document.createElement('div');
        empty.className = 'history-empty';
        empty.innerHTML = '<div><strong>Перший вечір ще попереду</strong><p>Тут з’являться твої останні 10 підборів. Почни з форми вище.</p></div>';
        historyPanel.append(empty);
        return;
    }
    const list = document.createElement('div');
    list.className = 'history-list';
    for (const [index, record] of history.slice(0, 10).entries()) {
        const movie = data.movies.find(item => item.original_title === record.movieId);
        const item = document.createElement('details');
        item.className = 'history-item';
        item.dataset.historyId = record.id;
        item.innerHTML = `<summary><span class="history-number">${String(index + 1).padStart(2, '0')}</span><span class="history-film"><strong>${escape(movie?.title ?? 'Без збігів')}</strong><small>${movie ? `${escape(movie.original_title)} · ${movie.minutes} хв` : 'Спробуй змінити умови'}</small></span><span class="history-mood">${escape(data.moods[record.mood])}</span><span class="history-date">${escape(dateLabel(record.created_at))}</span><span class="expand-icon" aria-hidden="true">+</span></summary><div class="history-details"><div class="tags"><span>${escape(data.genres[record.genre])}</span><span>До ${record.max_minutes} хв</span><span>Підбір №${record.id}</span></div><p>${escape(movie?.description ?? 'Фільму з такими умовами в каталозі немає.')}</p></div>`;
        list.append(item);
    }
    historyPanel.append(list);
}

function renderResult(query, movie) {
    if (!movie) {
        resultPanel.innerHTML = '<div class="empty-result no-match"><h2 id="result-title">Цього разу без збігів</h2><p>Спробуй інший жанр або додай часу.</p><span class="empty-caption">Спробу додано в історію</span></div>';
        return;
    }
    resultPanel.innerHTML = `<div class="result-body"><h2 id="result-title">${escape(movie.title)}</h2><p class="movie-meta">${escape(movie.original_title)} <span>·</span> ${movie.year} <span>·</span> ${movie.minutes} хв</p><div class="tags">${movie.genres.map(genre => `<span>${escape(data.genres[genre])}</span>`).join('')}</div><p class="movie-description">${escape(movie.description)}</p><p class="match-reason">Відповідає настрою «${escape(data.moods[query.mood])}» та вкладається у твої ${query.max_minutes} хв.</p><a class="source-link" href="${escape(movie.source)}" target="_blank" rel="noopener noreferrer">Про фільм на сайті студії<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a></div>`;
}

form.addEventListener('submit', event => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const values = new FormData(form);
    const query = {
        mood: values.get('mood'), genre: values.get('genre'), max_minutes: Number(values.get('max_minutes')),
    };
    if (!validQuery(query, data.moods, data.genres)) return;
    const movie = pickMovie(data.movies, query);
    history.unshift({
        ...query, id: (history[0]?.id ?? 0) + 1,
        movieId: movie?.original_title ?? null, created_at: new Date().toISOString(),
    });
    history = history.slice(0, 200);
    if (storageAvailable) {
        try {
            localStorage.setItem(storageKey, JSON.stringify(history));
        } catch {
            storageAvailable = false;
            storageWarning();
        }
    }
    renderResult(query, movie);
    renderHistory();
    resultPanel.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'start' });
});

renderHistory();
form.querySelector('button[type="submit"]').disabled = false;
