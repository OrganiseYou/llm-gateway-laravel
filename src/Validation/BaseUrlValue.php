<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\GatewayConfig;

/**
 * A base URL as the library takes it: absolute, http or https, with a host, without user info, query or fragment.
 * Whether the address may be reached is the outbound rule's question, not this rule's.
 */
final readonly class BaseUrlValue implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }
        if (! is_string($value)) {
            $fail('The :attribute must be text.');

            return;
        }

        try {
            new GatewayConfig(RetryPolicy::none(), $value);
        } catch (InvalidArgumentException) {
            $fail('The :attribute must be an http or https address with a host, without user info, query or fragment.');
        }
    }
}
