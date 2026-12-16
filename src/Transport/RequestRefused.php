<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Transport;

use RuntimeException;

/**
 * Thrown by an outbound rule to refuse a request: the attempt ends as the transport failure "blocked". Its message
 * is copied nowhere; the gateway reports the reason not_configured with a text of the library.
 */
final class RequestRefused extends RuntimeException {}
