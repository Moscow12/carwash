<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Rejects misspelled {placeholders}, which would otherwise reach customers as typed. */
class KnownPlaceholders implements ValidationRule
{
    /**
     * @param  array<int, string>  $allowed
     */
    public function __construct(private readonly array $allowed)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        preg_match_all('/\{([^{}]*)\}/', (string) $value, $matches);

        if ($unknown = array_diff($matches[1], $this->allowed)) {
            $fail(__('Unknown placeholder: {:unknown}.', ['unknown' => implode('}, {', $unknown)]));
        }
    }
}
