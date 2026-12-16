<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Transport;

/**
 * The application's rule for every request that leaves: which addresses may be reached, and how. The application
 * binds its own; the package only gives it the place to stand. Without a bound rule no gateway is built (fail
 * closed), unless `llm-gateway.transport.require_outbound_rule` is false.
 *
 * The middleware runs on every attempt, inside Guzzle's redirect handling (which never follows: redirects are off)
 * and before the sign-in headers are added: the request it sees carries "[secret]" in their place. It may refuse by
 * throwing RequestRefused, which ends the attempt as the transport failure "blocked" (not retried); anything else it
 * throws passes the transport and the gateway unchanged. It may change the options of the attempt (pin the address
 * it checked, for example), never the address: a request whose address or Host header changed is refused.
 */
interface OutboundRule
{
    /**
     * A Guzzle middleware: `fn(callable $handler): callable`, the inner callable taking a
     * Psr\Http\Message\RequestInterface and the request options.
     */
    public function middleware(): callable;
}
