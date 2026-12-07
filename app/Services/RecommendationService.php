<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecommendationService
{
    public const MOODS = [
        'relax' => 'Хочу розслабитися',
        'adventure' => 'Хочу пригод',
        'think' => 'Хочу замислитися',
        'inspire' => 'Шукаю натхнення',
    ];

    public const GENRES = [
        'any' => 'Будь-який жанр',
        'animation' => 'Анімація',
        'comedy' => 'Комедія',
        'adventure' => 'Пригоди',
        'sci-fi' => 'Фантастика',
        'drama' => 'Драма',
    ];

    public function recommend(array $data): array
    {
        $matches = array_values(array_filter(config('movies'), function (array $movie) use ($data): bool {
            return in_array($data['mood'], $movie['moods'], true)
                && ($data['genre'] === 'any' || in_array($data['genre'], $movie['genres'], true))
                && $movie['minutes'] <= (int) $data['max_minutes'];
        }));

        // Випадковий вибір тільки серед фільмів, які відповідають усім умовам.
        $movie = $matches === [] ? null : $matches[random_int(0, count($matches) - 1)];
        $result = [
            'mood' => $data['mood'],
            'genre' => $data['genre'],
            'max_minutes' => (int) $data['max_minutes'],
            'movie' => $movie,
        ];

        $result['id'] = DB::table('recommendations')->insertGetId([
            'mood' => $result['mood'],
            'genre' => $result['genre'],
            'max_minutes' => $result['max_minutes'],
            // Зберігаємо копію результату: зміна каталогу не змінить історію.
            'movie' => $movie === null ? null : json_encode($movie, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $result;
    }

    public function latestTen(): Collection
    {
        return DB::table('recommendations')->orderByDesc('id')->limit(10)->get()
            ->map(function (object $record): object {
                $record->movie = $record->movie === null ? null : json_decode($record->movie, true, 512, JSON_THROW_ON_ERROR);

                return $record;
            });
    }
}
