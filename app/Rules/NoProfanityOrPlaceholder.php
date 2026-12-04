<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class NoProfanityOrPlaceholder implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $blocked = ['test', 'asdf', 'none', 'n/a', 'idk'];
        if (in_array(strtolower(trim((string) $value)), $blocked)) {
            $fail("The {$attribute} must be a real, descriptive value (not '{$value}').");
        }
    }
}
