<?php

namespace App\Http\Requests;

use App\Rules\ViewingTimeValidator;
use App\Services\RecommendationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecommendationRequest extends FormRequest
{
    protected $redirectRoute = 'recommendations';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if (! $this->isMethod('post')) {
            return [];
        }

        return [
            'mood' => ['bail', 'required', 'string', Rule::in(array_keys(RecommendationService::MOODS))],
            'genre' => ['bail', 'required', 'string', Rule::in(array_keys(RecommendationService::GENRES))],
            'max_minutes' => ['bail', 'required', 'integer', 'min:60', 'max:240', new ViewingTimeValidator],
        ];
    }

    public function messages(): array
    {
        return [
            'mood.required' => 'Обери настрій для вечора.',
            'mood.string' => 'Обери настрій зі списку.',
            'mood.in' => 'Такого настрою немає у списку.',
            'genre.required' => 'Обери жанр або варіант «Будь-який».',
            'genre.string' => 'Обери жанр зі списку.',
            'genre.in' => 'Такого жанру немає у списку.',
            'max_minutes.required' => 'Вкажи, скільки маєш часу.',
            'max_minutes.integer' => 'Час має бути цілим числом хвилин.',
            'max_minutes.min' => 'Мінімальний час — 60 хвилин.',
            'max_minutes.max' => 'Максимальний час — 240 хвилин.',
        ];
    }
}
