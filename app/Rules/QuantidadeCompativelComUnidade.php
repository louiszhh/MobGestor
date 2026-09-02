<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// Quantidade deve ser inteira para qualquer unidade, exceto metro (Fita de Borda),
// que aceita fracao (ex. 22,5 m).
class QuantidadeCompativelComUnidade implements ValidationRule
{
    public function __construct(private readonly ?string $unidade)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->unidade === 'm') {
            return;
        }

        if (! is_numeric($value) || (float) $value != (int) $value) {
            $fail('O campo :attribute deve ser um número inteiro para esta unidade.');
        }
    }
}
