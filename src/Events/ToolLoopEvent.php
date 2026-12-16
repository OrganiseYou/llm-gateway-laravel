<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Events;

use OrganiseYou\LlmGateway\Loop\LoopEvent;

/**
 * A Laravel event for each event of the library's tool loop run through Loop\DispatchingToolLoop: a round started,
 * text of a round, a tool call asked for, its result, a round finished, the loop finished. It carries the library's
 * event as it is; ask its class (`$event->event instanceof RoundText`). Dispatched synchronously, at the moment the
 * loop gives it.
 */
final readonly class ToolLoopEvent
{
    public function __construct(public LoopEvent $event) {}
}
