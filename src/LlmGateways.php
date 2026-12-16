<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel;

use OrganiseYou\LlmGateway\Contract\Credentials\Credentials;
use OrganiseYou\LlmGateway\Contract\Gateway;
use OrganiseYou\LlmGateway\Contract\GatewayException;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGatewayLaravel\Catalogue\UnknownEntry;
use OrganiseYou\LlmGatewayLaravel\Transport\MissingOutboundRule;
use SensitiveParameter;

/**
 * Builds a gateway from a catalogue entry. The application decides which entry an organisation uses and reads the
 * key from its own vault; this takes both as arguments and reads no key itself. Sends nothing.
 *
 * Type-hint this interface: in tests, Testing\FakeLlmGateways::bind() puts the library's FakeGateway behind it.
 */
interface LlmGateways
{
    /**
     * @param string $entryId the id of an entry that is switched on
     * @param string|null $baseUrl the customer's own address, for an entry that asks for one or allows one
     * @param array<string, string> $settings the customer's values for the fields of the entry, by field key; never a
     *                                        secret
     * @param RetryPolicy|null $retry null for the policy of the config
     *
     * @throws UnknownEntry when no entry with this id is switched on
     * @throws GatewayException with the reason not_configured, when the credentials, the base URL or the settings do
     *                          not fit the entry
     * @throws MissingOutboundRule when no outbound rule is bound and the config asks for one
     */
    public function make(
        string $entryId,
        #[SensitiveParameter]
        Credentials $credentials,
        #[SensitiveParameter]
        ?string $baseUrl = null,
        array $settings = [],
        ?RetryPolicy $retry = null,
    ): Gateway;

    /**
     * The address every request of such a gateway will start with, so the application can run its own check on it
     * when the customer saves the settings. Sends nothing.
     *
     * @param array<string, string> $settings
     *
     * @throws UnknownEntry
     * @throws GatewayException with the reason not_configured, as make()
     */
    public function resolveBaseUrl(
        string $entryId,
        #[SensitiveParameter]
        ?string $baseUrl = null,
        array $settings = [],
    ): string;
}
