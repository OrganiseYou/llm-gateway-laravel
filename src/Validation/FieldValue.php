<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use OrganiseYou\LlmGateway\Preset\PresetField;

/**
 * A value of one field of an entry, as the library will take it: the field's own pattern (PresetField::accepts()),
 * visible ASCII for a field sent as a header, and only letters, digits and `. _ ~ -` for a field that fills a part of
 * the address. The messages never repeat the value.
 */
final readonly class FieldValue implements ValidationRule
{
    public function __construct(
        private PresetField $field,
        private bool $inAddress = false,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be text.');

            return;
        }
        if ($value === '') {
            return;
        }
        if (! $this->field->accepts($value)) {
            $fail('The :attribute does not have the form this provider asks for.');

            return;
        }
        if ($this->field->header !== null && preg_match('/^[\x21-\x7e]+$/D', $value) !== 1) {
            $fail('The :attribute may hold only visible ASCII characters, without spaces.');

            return;
        }
        if ($this->inAddress && (preg_match('/^[A-Za-z0-9._~-]+$/D', $value) !== 1 || $value === '.' || $value === '..')) {
            $fail('The :attribute may hold only letters, digits and . _ ~ -.');
        }
    }
}
