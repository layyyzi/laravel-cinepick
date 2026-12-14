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
        $matches = [];
        foreach (config('movies') as $movie) {
            $rightMood = in_array($data['mood'], $movie['moods'], true);
            $rightGenre = $data['genre'] === 'any' || in_array($data['genre'], $movie['genres'], true);
            $enoughTime = $movie['minutes'] <= $data['max_minutes'];

            if ($rightMood && $rightGenre && $enoughTime) {
                $matches[] = $movie;
            }
        }

        $movie = empty($matches) ? null : $matches[array_rand($matches)];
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
            'movie' => $movie === null ? null : json_encode($movie, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $result;
    }

    public function latestTen(): Collection
    {
        $history = DB::table('recommendations')->orderByDesc('id')->limit(10)->get();

        foreach ($history as $record) {
            $record->movie = $record->movie === null ? null : json_decode($record->movie, true, 512, JSON_THROW_ON_ERROR);
        }

        return $history;
    }
}
