<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// Concept: Rule objects (Validation > Custom Validation Rules > Using Rule Objects)
// Goal: fail when the value is "N/A", in any letter case, ignoring spaces around it
// Structure: class NotNa implements ValidationRule { public function validate(string $attribute, mixed $value, Closure $fail): void { ... } }
// Why: one reusable rule for every required field on all four pages
class NotNa implements ValidationRule
{

    public function validate(string $attribute, mixed $value, Closure $fail): void {
        $invalidValues = [
            'N/A',
            'NA',
            'N.A',
            'NONE',
            'N.A.'
        ];

        if (is_string($value) && in_array(strtoupper(trim($value)), $invalidValues, true)
         ) {
            $fail("The :attribute field cannot be N/A.");
        }
    }
    // Concept: trim() and strtoupper() (PHP manual, String Functions); is_string() (PHP manual, Variable handling)
    // Goal: compare only string values; numbers, dates and booleans pass untouched
    // Structure: if (is_string($value) && strtoupper(trim($value)) === '...') { ... }
    // Why: $value is mixed, so calling trim() on an array or integer would throw an error



    // Concept: The $fail callback (Validation > Using Rule Objects)
    // Goal: report "The :attribute field cannot be N/A."
    // Structure: $fail('...');
    // Why: :attribute is replaced with the field name, so the same message works on every field
}