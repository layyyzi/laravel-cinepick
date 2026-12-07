<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ViewingTimeValidator implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Плануємо вечір блоками по 15 хвилин.
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value % 15 !== 0) {
            $fail('Обери час із кроком 15 хвилин: наприклад, 90, 105 або 120.');
        }
    }
}
