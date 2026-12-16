<?php

declare(strict_types=1);

use OrganiseYou\LlmGateway\Contract\Capabilities;
use OrganiseYou\LlmGateway\Contract\Gateway;
use OrganiseYou\LlmGateway\Contract\JsonSchema;
use OrganiseYou\LlmGateway\Contract\Message;
use OrganiseYou\LlmGateway\Contract\Request;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\Contract\Stream\StreamFinished;
use OrganiseYou\LlmGateway\Contract\Support;
use OrganiseYou\LlmGateway\Contract\ToolDefinition;
use OrganiseYou\LlmGateway\GatewayConfig;
use OrganiseYou\LlmGateway\GatewayFactory;
use OrganiseYou\LlmGateway\Testing\ContractFixture;
use OrganiseYou\LlmGateway\Testing\FakeClock;
use OrganiseYou\LlmGateway\Testing\FakeTransport;
use OrganiseYou\LlmGateway\Transport\HttpResponse;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\Tests\Support\EntrySubjects;

// Every entry builds, answers, streams and makes a tool round on the library's fake transport with the library's own
// fixtures of its format, sends only to its own address, and reports the capabilities the library's design states for
// it (docs/design/adapters.md of the library, section 6.2). The briefing's "done when", point 2.

/**
 * @return array{Gateway, FakeTransport, string}
 */
function entryGateway(string $id): array
{
    $subject = EntrySubjects::all()[$id];
    $preset = Catalogue::everyShippedEntry()->preset($id);
    $transport = new FakeTransport();
    $config = new GatewayConfig(RetryPolicy::none(), $subject['baseUrl'], $subject['settings'], clock: new FakeClock());

    return [GatewayFactory::create($preset, $subject['credentials'], $transport, $config), $transport, GatewayFactory::resolveBaseUrl($preset, $config)];
}

function wholeAnswer(string $id, ContractFixture $case): HttpResponse
{
    $response = EntrySubjects::all()[$id]['fixtures']->answer($case);
    if (! $response instanceof HttpResponse) {
        throw new RuntimeException('No fixture for ' . $case->value);
    }

    return $response;
}

/**
 * @return list<string>
 */
function shippedIds(): array
{
    return Catalogue::everyShippedEntry()->ids();
}

it('has a test subject for every shipped entry', function (): void {
    expect(array_keys(EntrySubjects::all()))->toBe(shippedIds());
});

it('answers, streams and makes a tool round on the fake transport, at its own address only', function (string $id): void {
    [$gateway, $transport, $base] = entryGateway($id);
    $subject = EntrySubjects::all()[$id];
    $request = new Request($subject['model'], [Message::user('Say hello.')], 30.0);

    $transport->willReturn(wholeAnswer($id, ContractFixture::PlainAnswer));
    $answer = $gateway->complete($request);
    expect($answer->text)->not->toBe('');

    if ($gateway->capabilities($subject['model'])->streaming === Support::Native) {
        $chunks = $subject['fixtures']->stream(ContractFixture::PlainAnswer);
        expect($chunks)->toBeArray();
        /** @var list<string> $chunks */
        $transport->willStream(200, ['Content-Type' => 'text/event-stream'], ...$chunks);
    } else {
        // An emulated stream is one plain request, given as the events of a stream.
        $transport->willReturn(wholeAnswer($id, ContractFixture::PlainAnswer));
    }
    $last = null;
    foreach ($gateway->stream($request) as $event) {
        $last = $event;
    }
    expect($last)->toBeInstanceOf(StreamFinished::class);

    $capabilities = $gateway->capabilities($subject['model']);
    if ($capabilities->toolCalling === Support::Native) {
        $tool = new ToolDefinition('lookup', 'Looks a word up.', JsonSchema::fromArray(['type' => 'object', 'properties' => ['word' => ['type' => 'string']]]));
        $transport->willReturn(wholeAnswer($id, ContractFixture::ToolCall));
        $called = $gateway->complete($request->withTools([$tool]));
        expect($called->toolCalls)->not->toBe([]);

        $messages = [...$request->messages, $called->toMessage()];
        foreach ($called->toolCalls as $call) {
            $messages[] = Message::toolResult($call->id, $call->name, 'found');
        }
        $transport->willReturn(wholeAnswer($id, ContractFixture::PlainAnswer));
        expect($gateway->complete($request->withTools([$tool])->withMessages($messages))->text)->not->toBe('');
    }

    foreach ($transport->requests() as $sent) {
        expect(str_starts_with($sent->url, $base . '/') || str_starts_with($sent->url, $base . ':'))->toBeTrue($sent->url);
    }
})->with(shippedIds());

it('never shares a host with its sibling entry', function (string $one, string $other): void {
    [, , $first] = entryGateway($one);
    [, , $second] = entryGateway($other);

    expect(parse_url($first, PHP_URL_HOST))->not->toBe(parse_url($second, PHP_URL_HOST));
})->with([
    ['openai', 'openai-eu'],
    ['mistral', 'mistral-eu'],
    ['kimi', 'kimi-cn'],
    ['vertex-ai', 'vertex-ai-eu'],
]);

// N native, E emulated, - none; then the temperature: a accepted, x not accepted. For a model no override names.
it('reports the capabilities the library\'s design states for it', function (string $id, string $expected): void {
    [$gateway] = entryGateway($id);
    $capabilities = $gateway->capabilities(EntrySubjects::all()[$id]['model']);

    $letter = fn(Support $support): string => match ($support) {
        Support::Native => 'N',
        Support::Emulated => 'E',
        Support::None => '-',
    };
    $actual = implode('', array_map($letter, [
        $capabilities->toolCalling,
        $capabilities->forcedToolCall,
        $capabilities->parallelToolCalls,
        $capabilities->structuredOutput,
        $capabilities->toolsWithStructuredOutput,
        $capabilities->streaming,
        $capabilities->modelListing,
    ])) . ' ' . ($capabilities->temperature === Support::Native ? 'a' : 'x');

    expect($capabilities)->toBeInstanceOf(Capabilities::class)
        ->and($actual)->toBe($expected);
})->with([
    ['openai', 'NNNNENN a'],
    ['openai-eu', 'NNNNENN a'],
    ['claude', 'NNNNNNN x'],
    ['gemini', 'NNNNENN a'],
    ['vertex-ai', 'NNNNEN- a'],
    ['vertex-ai-eu', 'NNNNEN- a'],
    ['cohere', 'NENNENN a'],
    ['aleph-alpha', 'NN-NENN a'],
    ['silo-ai', 'N--EEEN a'],
    ['lighton', '---E-NN a'],
    ['pleias', '---E-EN a'],
    ['mistral', 'NNNNENN a'],
    ['mistral-eu', 'NNNNENN a'],
    ['stackit', 'N--EEEN a'],
    ['grok', 'NNNNNNN a'],
    ['kimi', 'NENNENN x'],
    ['kimi-cn', 'NENNENN x'],
    ['lm-studio', 'N-NNENN a'],
    ['openai-compatible', 'N--EEEN a'],
]);
