<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Loop;

use Generator;
use Illuminate\Contracts\Events\Dispatcher;
use OrganiseYou\LlmGateway\Contract\Gateway;
use OrganiseYou\LlmGateway\Contract\Request;
use OrganiseYou\LlmGateway\Contract\WrongUse;
use OrganiseYou\LlmGateway\Loop\LoopEvent;
use OrganiseYou\LlmGateway\Loop\LoopFinished;
use OrganiseYou\LlmGateway\Loop\LoopLimits;
use OrganiseYou\LlmGateway\Loop\LoopResult;
use OrganiseYou\LlmGateway\Loop\ToolExecutor;
use OrganiseYou\LlmGateway\Loop\ToolLoop;
use OrganiseYou\LlmGatewayLaravel\Events\ToolLoopEvent;

/**
 * The library's tool loop, with each of its events also dispatched as a Laravel ToolLoopEvent, before the caller gets
 * it. Nothing else changes: the loop calls the model, hands every tool call to the application's executor (this
 * package runs no tool), and stops at an answer or at the application's limits. A caller that stops iterating stops
 * the loop. Holds only the gateway and the dispatcher.
 */
final readonly class DispatchingToolLoop
{
    private ToolLoop $loop;

    public function __construct(Gateway $gateway, private Dispatcher $events)
    {
        $this->loop = new ToolLoop($gateway);
    }

    /**
     * Runs the loop to its end, each round through Gateway::complete(), and returns how it ended.
     */
    public function complete(Request $request, ToolExecutor $executor, LoopLimits $limits): LoopResult
    {
        foreach ($this->run($request, $executor, $limits) as $event) {
            if ($event instanceof LoopFinished) {
                return $event->result;
            }
        }

        throw new WrongUse('The tool loop ended without its last event.');
    }

    /**
     * @return iterable<int, LoopEvent>
     */
    public function run(Request $request, ToolExecutor $executor, LoopLimits $limits): iterable
    {
        return $this->passOn($this->loop->run($request, $executor, $limits));
    }

    /**
     * The loop with each round through Gateway::stream(): the same events, with one RoundText per piece of text.
     *
     * @return iterable<int, LoopEvent>
     */
    public function stream(Request $request, ToolExecutor $executor, LoopLimits $limits): iterable
    {
        return $this->passOn($this->loop->stream($request, $executor, $limits));
    }

    /**
     * @param iterable<int, LoopEvent> $events
     * @return Generator<int, LoopEvent, mixed, void>
     */
    private function passOn(iterable $events): Generator
    {
        foreach ($events as $key => $event) {
            $this->events->dispatch(new ToolLoopEvent($event));

            yield $key => $event;
        }
    }
}
