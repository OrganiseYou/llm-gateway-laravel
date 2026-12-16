<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Tests\Support;

use Closure;
use OrganiseYou\LlmGatewayLaravel\Transport\OutboundRule;
use Psr\Http\Message\RequestInterface;

/**
 * An outbound rule for tests: it records every request it sees (with the headers it sees), and can be told to act on
 * a request before it passes it on: refuse it, throw something of its own, or change it.
 */
final class RecordingRule implements OutboundRule
{
    /** @var list<RequestInterface> */
    public array $seen = [];

    /** @var list<array<string, mixed>> */
    public array $options = [];

    /**
     * @param (Closure(RequestInterface, array<string, mixed>): array{RequestInterface, array<string, mixed>})|null $act
     */
    public function __construct(private readonly ?Closure $act = null) {}

    public function middleware(): callable
    {
        return fn(callable $handler): callable => function (RequestInterface $request, array $options) use ($handler) {
            $this->seen[] = $request;
            $this->options[] = $options;
            if ($this->act !== null) {
                [$request, $options] = ($this->act)($request, $options);
            }

            return $handler($request, $options);
        };
    }
}
