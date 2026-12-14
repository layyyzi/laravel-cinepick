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
            'max_minutes' => ['bail', 'required', 'integer', 'between:60,240', new ViewingTimeValidator],
        ];
    }

    public function messages(): array
    {
        return [
            'mood.*' => 'Обери настрій зі списку.',
            'genre.*' => 'Обери жанр зі списку.',
            'max_minutes.required' => 'Вкажи, скільки маєш часу.',
            'max_minutes.integer' => 'Час має бути цілим числом хвилин.',
            'max_minutes.between' => 'Вкажи час від 60 до 240 хвилин.',
        ];
    }
}
