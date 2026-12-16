<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Redaction;

use OrganiseYou\LlmGateway\Contract\Secret;

/**
 * The default redactor: it keeps nothing. The package itself never writes a secret anywhere.
 */
final readonly class NoRedaction implements RedactsSecrets
{
    public function remember(Secret $secret): void {}
}
