<?php

declare(strict_types=1);

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Event;
use OrganiseYou\LlmGateway\Contract\JsonSchema;
use OrganiseYou\LlmGateway\Contract\Message;
use OrganiseYou\LlmGateway\Contract\Request;
use OrganiseYou\LlmGateway\Contract\ToolCall;
use OrganiseYou\LlmGateway\Contract\ToolDefinition;
use OrganiseYou\LlmGateway\Loop\LoopFinished;
use OrganiseYou\LlmGateway\Loop\LoopLimits;
use OrganiseYou\LlmGateway\Loop\LoopStatus;
use OrganiseYou\LlmGateway\Loop\RoundFinished;
use OrganiseYou\LlmGateway\Loop\RoundStarted;
use OrganiseYou\LlmGateway\Loop\RoundText;
use OrganiseYou\LlmGateway\Loop\ToolCallRequested;
use OrganiseYou\LlmGateway\Loop\ToolExecutor;
use OrganiseYou\LlmGateway\Loop\ToolResult;
use OrganiseYou\LlmGateway\Loop\ToolResultReady;
use OrganiseYou\LlmGateway\Testing\FakeGateway;
use OrganiseYou\LlmGatewayLaravel\Events\ToolLoopEvent;
use OrganiseYou\LlmGatewayLaravel\Loop\DispatchingToolLoop;

function loopRequest(): Request
{
    return new Request('example-model', [Message::user('How warm is it in Utrecht?')], 30.0, tools: [
        new ToolDefinition('get_weather', 'Gives the temperature in a city.', JsonSchema::fromArray(['type' => 'object', 'properties' => ['city' => ['type' => 'string']]])),
    ]);
}

function weatherExecutor(): ToolExecutor
{
    return new class implements ToolExecutor {
        public function execute(ToolCall $call): ToolResult
        {
            return ToolResult::success('18 degrees');
        }
    };
}

it('dispatches every event of the loop as a Laravel event, in the order the loop gives them', function (): void {
    $gateway = (new FakeGateway())
        ->willCallTools(ToolCall::decoded('call_1', 'get_weather', ['city' => 'Utrecht'], '{"city":"Utrecht"}'))
        ->willAnswerText('It is 18 degrees in Utrecht.');
    $dispatched = [];
    Event::listen(ToolLoopEvent::class, function (ToolLoopEvent $event) use (&$dispatched): void {
        $dispatched[] = $event->event;
    });

    $loop = new DispatchingToolLoop($gateway, app(Dispatcher::class));
    $given = iterator_to_array($loop->run(loopRequest(), weatherExecutor(), new LoopLimits(5, 5)), false);

    expect($dispatched)->toBe($given)
        ->and(array_map(fn(object $event): string => $event::class, $given))->toBe([
            RoundStarted::class,
            RoundFinished::class,
            ToolCallRequested::class,
            ToolResultReady::class,
            RoundStarted::class,
            RoundText::class,
            RoundFinished::class,
            LoopFinished::class,
        ]);
});

it('returns the result of the loop from complete()', function (): void {
    $gateway = (new FakeGateway())->willAnswerText('Warm.');

    $result = (new DispatchingToolLoop($gateway, app(Dispatcher::class)))->complete(loopRequest(), weatherExecutor(), new LoopLimits(5, 5));

    expect($result->status)->toBe(LoopStatus::Answered)->and($result->answer?->text)->toBe('Warm.');
});

it('dispatches the events of a streamed loop too', function (): void {
    $gateway = (new FakeGateway())->willAnswerText('Warm.');
    Event::fake([ToolLoopEvent::class]);

    iterator_to_array((new DispatchingToolLoop($gateway, app(Dispatcher::class)))->stream(loopRequest(), weatherExecutor(), new LoopLimits(5, 5)), false);

    Event::assertDispatched(ToolLoopEvent::class, fn(ToolLoopEvent $event): bool => $event->event instanceof LoopFinished);
});
