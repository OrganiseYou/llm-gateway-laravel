<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Transport\Internal;

use OrganiseYou\LlmGateway\Transport\TransportFailure;
use RuntimeException;

/**
 * @internal What reached the transport from below the point where the sign-in headers were added, without a word of
 *           it: what the HTTP client threw there can hold the request with those headers revealed. Only the kind of
 *           failure, and for an error the class name, survive.
 */
final class SendFailed extends RuntimeException
{
    /**
     * @param class-string|null $errorClass the class of an \Error that was thrown there, which is a fault in code
     */
    public function __construct(
        public readonly ?TransportFailure $failure,
        public readonly bool $hitTimeLimit = false,
        public readonly ?string $errorClass = null,
    ) {
        parent::__construct();

        WithoutArguments::strip($this);
    }
}
