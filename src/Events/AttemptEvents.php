<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Events;

use Illuminate\Contracts\Events\Dispatcher;
use OrganiseYou\LlmGateway\Transport\AttemptFinished as Finished;
use OrganiseYou\LlmGateway\Transport\AttemptObserver;
use OrganiseYou\LlmGateway\Transport\AttemptStarted as Started;

/**
 * The library's attempt observer as Laravel events. What a listener throws is dropped by the library: reporting never
 * changes a call.
 */
final readonly class AttemptEvents implements AttemptObserver
{
    public function __construct(private Dispatcher $events) {}

    public function attemptStarted(Started $attempt): void
    {
        $this->events->dispatch(new AttemptStarted($attempt));
    }

    public function attemptFinished(Finished $attempt): void
    {
        $this->events->dispatch(new AttemptFinished($attempt));
    }
}
