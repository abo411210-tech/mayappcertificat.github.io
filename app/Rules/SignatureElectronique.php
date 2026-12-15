<?php

namespace App\Rules;

use App\Services\SignatureService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\ValidationException;

/**
 * Vérifie qu'une valeur est bien une signature PNG dessinée dans le
 * formulaire (data URL), décodable et non vide.
 */
class SignatureElectronique implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        try {
            app(SignatureService::class)->decoder($value, $attribute);
        } catch (ValidationException $exception) {
            $messages = collect($exception->errors())->flatten();

            $fail($messages->first() ?? 'La signature est invalide.');
        }
    }
}
