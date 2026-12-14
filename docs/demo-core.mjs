export function validQuery(query, moods, genres) {
    return typeof query.mood === 'string' && typeof query.genre === 'string'
        && Object.hasOwn(moods, query.mood)
        && Object.hasOwn(genres, query.genre)
        && Number.isInteger(query.max_minutes)
        && query.max_minutes >= 60
        && query.max_minutes <= 240
        && query.max_minutes % 15 === 0;
}

export function pickMovie(movies, query, random = Math.random) {
    const matches = movies.filter(movie => movie.moods.includes(query.mood)
        && (query.genre === 'any' || movie.genres.includes(query.genre))
        && movie.minutes <= query.max_minutes);
    return matches.length ? matches[Math.floor(random() * matches.length)] : null;
}

export function readHistory(raw, data) {
    try {
        const records = JSON.parse(raw ?? '[]');
        if (!Array.isArray(records)) return [];
        return records.filter(record => record && Number.isSafeInteger(record.id) && record.id > 0
            && validQuery(record, data.moods, data.genres)
            && typeof record.created_at === 'string' && Number.isFinite(Date.parse(record.created_at))
            && (record.movieId === null || data.movies.some(movie => movie.original_title === record.movieId)))
            .map(record => ({
                id: record.id, mood: record.mood, genre: record.genre,
                max_minutes: record.max_minutes, movieId: record.movieId, created_at: record.created_at,
            }))
            .sort((a, b) => b.id - a.id).slice(0, 200);
    } catch {
        return [];
    }
}

export function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, character => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[character]);
}
