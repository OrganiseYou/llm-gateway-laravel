<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Redaction;

use OrganiseYou\LlmGateway\Contract\Secret;

/**
 * The application's redactor: told every secret value of the credentials of a gateway before the gateway is
 * returned, so before its first request, and so before any attempt event. Bind your own; the default remembers
 * nothing.
 *
 * A short-lived token (a BearerToken) has no secret before it is asked for: register it in your token supplier,
 * where you make it.
 */
interface RedactsSecrets
{
    public function remember(Secret $secret): void;
}
