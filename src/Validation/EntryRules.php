<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Validation;

use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;

/**
 * Laravel validation rules for what a customer fills in for an entry, built from the entry's own data, so that the
 * application's settings form and the library agree on what a valid value is. Each value rule asks the library's
 * own test of it. The one check across fields (a setting the address needs when no base URL is given) is
 * LlmGateways::resolveBaseUrl(): run it once the fields pass.
 */
final readonly class EntryRules
{
    /**
     * The rules per field key, for the settings array: `required` or `nullable`, `string`, and the field's form.
     *
     * @return array<string, list<mixed>>
     */
    public static function settings(Preset $preset): array
    {
        $inAddress = $preset->placeholders();

        $rules = [];
        foreach ($preset->fields as $field) {
            $rules[$field->key] = [
                $field->required ? 'required' : 'nullable',
                'string',
                new FieldValue($field, in_array($field->key, $inAddress, true)),
            ];
        }

        return $rules;
    }

    /**
     * The rules for the base URL: required when the customer must give one, prohibited when the address is fixed,
     * and else optional; a value given must be an address the library takes.
     *
     * @return list<mixed>
     */
    public static function baseUrl(Preset $preset): array
    {
        return [
            match ($preset->baseUrlRule) {
                BaseUrlRule::CustomerMust => 'required',
                BaseUrlRule::Fixed => 'prohibited',
                BaseUrlRule::CustomerMay => 'nullable',
            },
            'string',
            new BaseUrlValue(),
        ];
    }
}
