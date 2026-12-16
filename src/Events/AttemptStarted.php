<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Events;

use OrganiseYou\LlmGateway\Transport\AttemptStarted as Attempt;

/**
 * A Laravel event before one HTTP attempt of a gateway this package built. It carries the library's report as it is:
 * read the request with `$event->attempt->request->toArray()`, where every secret header shows as "[secret]". Never
 * call `allHeaders()` on it: that is the transport's form, with the secrets revealed.
 *
 * Dispatched synchronously. A queued listener cannot take it: the request holds the library's Secret values, which
 * refuse to be serialized, so no queue payload ever holds a key. Copy what you keep in a synchronous listener.
 */
final readonly class AttemptStarted
{
    public function __construct(public Attempt $attempt) {}
}
