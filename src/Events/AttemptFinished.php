<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Events;

use OrganiseYou\LlmGateway\Transport\AttemptFinished as Attempt;

/**
 * A Laravel event after one HTTP attempt of a gateway this package built, also for a stream when it ends, breaks or
 * is given up. It carries the library's report as it is: the request with its secret headers masked
 * (`toArray()`), the response as the provider sent it, the outcome, the transport failure, whether the library tries
 * again, and the duration. A provider can repeat a key in its response: pass the body through the redactor the
 * package handed the secrets to before you store it.
 *
 * Dispatched synchronously; a queued listener cannot take it, as AttemptStarted says.
 */
final readonly class AttemptFinished
{
    public function __construct(public Attempt $attempt) {}
}
