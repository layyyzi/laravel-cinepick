import assert from 'node:assert/strict';
import { readFileSync, existsSync } from 'node:fs';
import { validQuery, pickMovie, readHistory, escapeHtml } from '../docs/demo-core.mjs';

const html = readFileSync(new URL('../docs/index.html', import.meta.url), 'utf8');
const embedded = html.match(/<script id="cinepick-data" type="application\/json">(.*?)<\/script>/s);
assert.ok(embedded, 'The generated demo includes the catalog');
const data = JSON.parse(embedded[1]);
assert.equal(data.movies.length, 8);
assert.ok(html.includes('Демоверсія'));
assert.ok(!html.includes('name="_token"'), 'No Laravel session token is published');
assert.ok(!html.includes('cinepick.example'), 'No build host URL remains');
assert.ok(!html.includes('127.0.0.1'), 'No localhost URL is published');
assert.ok(html.includes('href="./style.css?v=3"'));
assert.ok(html.includes('src="./demo.js"'));
assert.ok(existsSync(new URL('../docs/.nojekyll', import.meta.url)));
assert.equal(readFileSync(new URL('../docs/style.css', import.meta.url), 'utf8'), readFileSync(new URL('../public/style.css', import.meta.url), 'utf8'));

const query = { mood: 'think', genre: 'sci-fi', max_minutes: 150 };
assert.ok(validQuery(query, data.moods, data.genres));
assert.equal(pickMovie(data.movies, query, () => 0).original_title, 'The Martian');
assert.equal(pickMovie(data.movies, { ...query, max_minutes: 90 }), null);
assert.equal(pickMovie(data.movies, { mood: 'relax', genre: 'drama', max_minutes: 105 }, () => 0).original_title, 'Soul');
for (const change of [{ mood: 'bad' }, { mood: 'toString' }, { genre: 'bad' }, { max_minutes: 121 }, { max_minutes: 45 }, { max_minutes: 255 }, { max_minutes: '120' }]) {
    assert.equal(validQuery({ ...query, ...change }, data.moods, data.genres), false);
}

const records = Array.from({ length: 12 }, (_, index) => ({
    ...query, id: index + 1, movieId: 'The Martian', created_at: new Date().toISOString(),
}));
const history = readHistory(JSON.stringify(records), data);
assert.deepEqual(history.slice(0, 10).map(record => record.id), [12, 11, 10, 9, 8, 7, 6, 5, 4, 3]);
assert.deepEqual(readHistory('broken JSON', data), []);
assert.deepEqual(readHistory('{}', data), []);
assert.deepEqual(readHistory(JSON.stringify([{ ...records[0], movieId: '<img onerror=alert(1)>' }]), data), []);
assert.deepEqual(readHistory(JSON.stringify([{ ...records[0], id: -1 }]), data), []);
assert.equal(escapeHtml('<img src=x onerror="alert(1)">'), '&lt;img src=x onerror=&quot;alert(1)&quot;&gt;');
console.log('Pages demo checks passed: catalog, filters, validation, saved history, relative paths and escaped output.');
