<?php

declare(strict_types=1);

use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Request as LaravelRequest;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use OrganiseYou\LlmGateway\Contract\Credentials\BearerKey;
use OrganiseYou\LlmGateway\Contract\Credentials\HeaderKey;
use OrganiseYou\LlmGateway\Contract\ErrorReason;
use OrganiseYou\LlmGateway\Contract\Gateway;
use OrganiseYou\LlmGateway\Contract\GatewayException;
use OrganiseYou\LlmGateway\Contract\JsonSchema;
use OrganiseYou\LlmGateway\Contract\Message;
use OrganiseYou\LlmGateway\Contract\Operation;
use OrganiseYou\LlmGateway\Contract\Request;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\Contract\Secret;
use OrganiseYou\LlmGateway\Contract\Stream\StreamFinished;
use OrganiseYou\LlmGateway\Contract\Stream\TextDelta;
use OrganiseYou\LlmGateway\Contract\ToolDefinition;
use OrganiseYou\LlmGateway\Contract\WrongUse;
use OrganiseYou\LlmGateway\Testing\AdapterFixtures;
use OrganiseYou\LlmGateway\Testing\ContractFixture;
use OrganiseYou\LlmGateway\Transport\AttemptOutcome;
use OrganiseYou\LlmGateway\Transport\HttpResponse;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\Catalogue\UnknownEntry;
use OrganiseYou\LlmGatewayLaravel\Events\AttemptFinished;
use OrganiseYou\LlmGatewayLaravel\Events\AttemptStarted;
use OrganiseYou\LlmGatewayLaravel\GatewayBuilder;
use OrganiseYou\LlmGatewayLaravel\LlmGateways;
use OrganiseYou\LlmGatewayLaravel\Redaction\RedactsSecrets;
use OrganiseYou\LlmGatewayLaravel\Tests\Support\EntrySubjects;
use OrganiseYou\LlmGatewayLaravel\Tests\Support\RecordingRule;
use OrganiseYou\LlmGatewayLaravel\Transport\MissingOutboundRule;
use OrganiseYou\LlmGatewayLaravel\Transport\OutboundRule;

// The briefing's "done when", points 1 and 3: an application picks an entry by id (from its config), hands a key from
// its own vault, and gets an answer, a stream and a tool round through Contract\Gateway; Laravel's own fake stands
// where the provider would, with the library's fixtures as the provider's answers. Nothing reaches a network.

const BUILDER_KEY = 'test-key-not-a-real-one';

beforeEach(function (): void {
    app()->instance(OutboundRule::class, new RecordingRule());
});

function fixtureBody(AdapterFixtures $fixtures, ContractFixture $case): string
{
    $response = $fixtures->answer($case);
    if (! $response instanceof HttpResponse) {
        throw new RuntimeException('No fixture for ' . $case->value);
    }

    return $response->body;
}

function streamBody(AdapterFixtures $fixtures, ContractFixture $case): string
{
    $chunks = $fixtures->stream($case);
    if (! is_array($chunks)) {
        throw new RuntimeException('No stream fixture for ' . $case->value);
    }

    return implode('', $chunks);
}

/**
 * The application's side: the entry id comes from its config, the key from its vault.
 */
function applicationGateway(): Gateway
{
    $entry = config('services.example-ai.entry');
    $credentials = $entry === 'claude' ? new HeaderKey(BUILDER_KEY) : new BearerKey(BUILDER_KEY);

    return app(LlmGateways::class)->make((string) $entry, $credentials, settings: EntrySubjects::all()[(string) $entry]['settings']);
}

it('gives an answer, a stream and a tool round through Gateway, with the provider named only in config', function (string $entry, string $host): void {
    config()->set('services.example-ai.entry', $entry);
    $fixtures = EntrySubjects::all()[$entry]['fixtures'];
    $model = EntrySubjects::all()[$entry]['model'];

    Http::fake([
        $host . '/*' => Http::sequence()
            ->push(fixtureBody($fixtures, ContractFixture::PlainAnswer), 200, ['Content-Type' => 'application/json'])
            ->push(streamBody($fixtures, ContractFixture::PlainAnswer), 200, ['Content-Type' => 'text/event-stream'])
            ->push(fixtureBody($fixtures, ContractFixture::ToolCall), 200, ['Content-Type' => 'application/json'])
            ->push(fixtureBody($fixtures, ContractFixture::PlainAnswer), 200, ['Content-Type' => 'application/json']),
    ]);

    $gateway = applicationGateway();
    $request = new Request($model, [Message::user('Say hello.')], 30.0);

    expect($gateway->complete($request)->text)->not->toBe('');

    $text = '';
    $last = null;
    foreach ($gateway->stream($request) as $event) {
        $text .= $event instanceof TextDelta ? $event->text : '';
        $last = $event;
    }
    expect($last)->toBeInstanceOf(StreamFinished::class)->and($text)->not->toBe('');

    $tool = new ToolDefinition('lookup', 'Looks a word up.', JsonSchema::fromArray(['type' => 'object', 'properties' => ['word' => ['type' => 'string']]]));
    $called = $gateway->complete($request->withTools([$tool]));
    expect($called->toolCalls)->not->toBe([]);
    $messages = [...$request->messages, $called->toMessage()];
    foreach ($called->toolCalls as $call) {
        $messages[] = Message::toolResult($call->id, $call->name, 'found');
    }
    expect($gateway->complete($request->withTools([$tool])->withMessages($messages))->text)->not->toBe('');

    // Four requests, each to the entry's own host, each with the sign-in masked for Laravel and its recorder.
    Http::assertSentCount(4);
    Http::assertSent(fn(LaravelRequest $sent): bool => str_starts_with($sent->url(), 'https://' . $host . '/')
        && ! str_contains(json_encode($sent->headers(), JSON_THROW_ON_ERROR), BUILDER_KEY));
})->with([
    'mistral' => ['mistral', 'api.mistral.ai'],
    'claude' => ['claude', 'api.anthropic.com'],
]);

it('refuses to build a gateway without an outbound rule, unless the config allows it', function (): void {
    app()->offsetUnset(OutboundRule::class);

    expect(fn() => app(LlmGateways::class)->make('mistral', new BearerKey(BUILDER_KEY)))->toThrow(MissingOutboundRule::class);

    config()->set('llm-gateway.transport.require_outbound_rule', false);
    expect(app(LlmGateways::class)->make('mistral', new BearerKey(BUILDER_KEY)))->toBeInstanceOf(Gateway::class);
});

it('answers an unknown or switched-off entry with a typed not-found, never with another entry', function (): void {
    config()->set('llm-gateway.entries.mistral-eu.enabled', false);

    expect(fn() => app(LlmGateways::class)->make('mistral-eu', new BearerKey(BUILDER_KEY)))->toThrow(UnknownEntry::class)
        ->and(fn() => app(LlmGateways::class)->make('nonexistent', new BearerKey(BUILDER_KEY)))->toThrow(UnknownEntry::class);
});

it('lays the options of the config over the entry', function (): void {
    config()->set('llm-gateway.entries.mistral.options', ['stream_usage' => 'on_request']);

    expect(app(Catalogue::class)->preset('mistral')->adapterOptions['stream_usage'])->toBe('on_request');
});

it('checks the base URL and the settings before anything is sent', function (): void {
    $gateways = app(LlmGateways::class);

    expect(fn() => $gateways->make('mistral', new BearerKey(BUILDER_KEY), 'https://elsewhere.example.test/v1'))
        ->toThrow(GatewayException::class, 'not_configured')
        ->and(fn() => $gateways->make('openai-compatible', new BearerKey(BUILDER_KEY)))
        ->toThrow(GatewayException::class, 'not_configured')
        ->and($gateways->resolveBaseUrl('vertex-ai', null, ['project' => 'example-project', 'location' => 'europe-west4']))
        ->toBe('https://europe-west4-aiplatform.googleapis.com/v1/projects/example-project/locations/europe-west4/publishers/google');
    Http::assertNothingSent();
});

it('hands the secrets to the application\'s redactor before the gateway is returned', function (): void {
    $redactor = new class implements RedactsSecrets {
        /** @var list<string> */
        public array $remembered = [];

        public function remember(Secret $secret): void
        {
            $this->remembered[] = $secret->reveal();
        }
    };
    app()->instance(RedactsSecrets::class, $redactor);

    app(LlmGateways::class)->make('mistral', new BearerKey(BUILDER_KEY));

    expect($redactor->remembered)->toBe([BUILDER_KEY]);
    Http::assertNothingSent();
});

it('dispatches every attempt as a Laravel event, with the library\'s report and the sign-in masked', function (): void {
    $fixtures = EntrySubjects::all()['mistral']['fixtures'];
    Http::fake(['api.mistral.ai/*' => Http::response(fixtureBody($fixtures, ContractFixture::PlainAnswer), 200, ['Content-Type' => 'application/json'])]);
    $started = [];
    $finished = [];
    Event::listen(AttemptStarted::class, function (AttemptStarted $event) use (&$started): void {
        $started[] = $event;
    });
    Event::listen(AttemptFinished::class, function (AttemptFinished $event) use (&$finished): void {
        $finished[] = $event;
    });

    app(LlmGateways::class)->make('mistral', new BearerKey(BUILDER_KEY))
        ->complete(new Request('example-large-1', [Message::user('Say hello.')], 30.0, traceId: 'trace-1'));

    expect($started)->toHaveCount(1)->and($finished)->toHaveCount(1);
    $attempt = $started[0]->attempt;
    expect($attempt->presetId)->toBe('mistral')
        ->and($attempt->operation)->toBe(Operation::Complete)
        ->and($attempt->traceId)->toBe('trace-1')
        ->and($attempt->request->toArray()['headers']['Authorization'])->toBe('[secret]')
        ->and($finished[0]->attempt->outcome)->toBe(AttemptOutcome::Succeeded)
        ->and($finished[0]->attempt->response?->status)->toBe(200);

    // A queued listener cannot take the event: no queue payload can hold a key.
    expect(fn() => serialize($started[0]))->toThrow(WrongUse::class);
});

it('waits between retries through Laravel\'s Sleep, so a test sees the waits and nothing waits', function (): void {
    Sleep::fake();
    $fixtures = EntrySubjects::all()['mistral']['fixtures'];
    Http::fake(['api.mistral.ai/*' => Http::sequence()
        ->push('{"error":{"code":"busy"}}', 503, ['Content-Type' => 'application/json'])
        ->push('{"error":{"code":"busy"}}', 503, ['Content-Type' => 'application/json'])
        ->push(fixtureBody($fixtures, ContractFixture::PlainAnswer), 200, ['Content-Type' => 'application/json'])]);

    $answer = app(LlmGateways::class)->make('mistral', new BearerKey(BUILDER_KEY), retry: new RetryPolicy([1.5, 3.0], 30.0))
        ->complete(new Request('example-large-1', [Message::user('Say hello.')], 60.0));

    expect($answer->attempts)->toBe(3);
    Sleep::assertSequence([Sleep::for(1.5)->seconds(), Sleep::for(3.0)->seconds()]);
});

it('uses the retry policy of the config when the call gives none', function (): void {
    config()->set('llm-gateway.retry', ['waits' => [], 'max_provider_wait' => 0.0]);
    Http::fake(['api.mistral.ai/*' => Http::response('{"error":{"code":"busy"}}', 503)]);

    try {
        app(LlmGateways::class)->make('mistral', new BearerKey(BUILDER_KEY))
            ->complete(new Request('example-large-1', [Message::user('Say hello.')], 30.0));
        throw new RuntimeException('No failure.');
    } catch (GatewayException $failed) {
        expect($failed->reason)->toBe(ErrorReason::Unavailable)->and($failed->attempts)->toBe(1);
    }
});

it('shows Laravel\'s own events the mask, never the key', function (): void {
    $fixtures = EntrySubjects::all()['mistral']['fixtures'];
    Http::fake(['api.mistral.ai/*' => Http::response(fixtureBody($fixtures, ContractFixture::PlainAnswer), 200)]);
    $seen = [];
    Event::listen(RequestSending::class, function (RequestSending $event) use (&$seen): void {
        $seen[] = $event->request->header('Authorization');
    });

    app(LlmGateways::class)->make('mistral', new BearerKey(BUILDER_KEY))
        ->complete(new Request('example-large-1', [Message::user('Say hello.')], 30.0));

    expect($seen)->toBe([['[secret]']]);
});

it('never lets a request of an application test reach a network', function (): void {
    expect(fn() => app(LlmGateways::class)->make('mistral', new BearerKey(BUILDER_KEY))
        ->complete(new Request('example-large-1', [Message::user('Say hello.')], 30.0)))
        ->toThrow(StrayRequestException::class);
});

it('is the class bound for LlmGateways', function (): void {
    expect(app(LlmGateways::class))->toBeInstanceOf(GatewayBuilder::class);
});
