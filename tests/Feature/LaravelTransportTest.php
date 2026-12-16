<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use OrganiseYou\LlmGateway\Contract\ForeignFault;
use OrganiseYou\LlmGateway\Contract\Secret;
use OrganiseYou\LlmGateway\Transport\HttpRequest;
use OrganiseYou\LlmGateway\Transport\TransportException;
use OrganiseYou\LlmGateway\Transport\TransportFailure;
use OrganiseYou\LlmGatewayLaravel\Tests\Support\RecordingRule;
use OrganiseYou\LlmGatewayLaravel\Transport\LaravelTransport;
use OrganiseYou\LlmGatewayLaravel\Transport\RequestRefused;
use Psr\Http\Message\RequestInterface;

// The transport on Laravel's HTTP client, with Guzzle's mock handler under everything: what reaches the handler is
// what would go on the wire. No request leaves the process.

const TRANSPORT_KEY = 'test-key-not-a-real-one';

// The mock handler stands where the network would: Laravel's guard against stray requests is lifted for it here,
// and put back in the last test.
beforeEach(function (): void {
    Http::preventStrayRequests(false);
});

function llmRequest(float $timeout = 30.0, string $url = 'https://llm.example.test/v1/chat/completions'): HttpRequest
{
    return new HttpRequest('POST', $url, ['Content-Type' => 'application/json'], ['Authorization' => new Secret('Bearer ' . TRANSPORT_KEY)], $timeout, '{"model":"example"}');
}

function transport(MockHandler $handler, ?RecordingRule $rule = null, ?float $attemptCap = null, bool $streamBodies = true): LaravelTransport
{
    return new LaravelTransport(app(Factory::class), $rule ?? new RecordingRule(), 10.0, $attemptCap, $streamBodies, $handler);
}

function failureOf(callable $call): TransportFailure
{
    try {
        $call();
    } catch (TransportException $failed) {
        expect($failed->getMessage())->toBe('')
            ->and($failed->getPrevious())->toBeNull()
            ->and((string) $failed)->not->toContain(TRANSPORT_KEY);

        return $failed->failure;
    }

    throw new RuntimeException('No transport failure.');
}

it('sends the request as the library built it, with the sign-in added under everything else', function (): void {
    $handler = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], '{"ok":true}')]);
    $rule = new RecordingRule();
    $laravelSaw = [];
    Event::listen(RequestSending::class, function (RequestSending $event) use (&$laravelSaw): void {
        $laravelSaw[] = $event->request->header('Authorization');
    });

    $response = transport($handler, $rule)->send(llmRequest());

    $sent = $handler->getLastRequest();
    expect($response->status)->toBe(200)
        ->and($response->body)->toBe('{"ok":true}')
        ->and($sent?->getMethod())->toBe('POST')
        ->and((string) $sent?->getUri())->toBe('https://llm.example.test/v1/chat/completions')
        ->and($sent?->getHeaderLine('Authorization'))->toBe('Bearer ' . TRANSPORT_KEY)
        ->and($sent?->getHeaderLine('Content-Type'))->toBe('application/json')
        ->and((string) $sent?->getBody())->toBe('{"model":"example"}')
        // Laravel's event and the application's rule see the mask, never the key.
        ->and($laravelSaw)->toBe([['[secret]']])
        ->and($rule->seen[0]->getHeaderLine('Authorization'))->toBe('[secret]');
});

it('turns redirects off, uses no proxy and no cookies, and gives the attempt its time', function (): void {
    $handler = new MockHandler([new Response(200)]);
    transport($handler, attemptCap: 5.0)->send(llmRequest(30.0));

    $options = $handler->getLastOptions();
    expect($options['allow_redirects'])->toBeFalse()
        ->and($options['http_errors'])->toBeFalse()
        ->and($options['cookies'])->toBeFalse()
        ->and($options['proxy'])->toBe('')
        ->and($options['timeout'])->toBe(5.0)
        ->and($options['connect_timeout'])->toBe(5.0);

    transport($handler = new MockHandler([new Response(200)]))->send(llmRequest(30.0));
    expect($handler->getLastOptions()['timeout'])->toBe(30.0)
        ->and($handler->getLastOptions()['connect_timeout'])->toBe(10.0);
});

it('never follows a redirect: a 3xx is the failure redirected, and nothing else is sent', function (int $status): void {
    $handler = new MockHandler([new Response($status, ['Location' => 'https://elsewhere.example.test/']), new Response(200)]);

    expect(failureOf(fn() => transport($handler)->send(llmRequest())))->toBe(TransportFailure::Redirected)
        ->and($handler->count())->toBe(1);
})->with([301, 302, 307, 308]);

it('returns every other status as a response', function (int $status): void {
    $handler = new MockHandler([new Response($status, [], '{"error":{"code":"x"}}')]);

    expect(transport($handler)->send(llmRequest())->status)->toBe($status);
})->with([400, 401, 404, 429, 500, 503]);

it('hands a stream out in pieces, and reads it whole when the config says so', function (bool $streamBodies): void {
    $handler = new MockHandler([new Response(200, ['Content-Type' => 'text/event-stream'], str_repeat('data: x' . "\n\n", 3000))]);

    $response = transport($handler, streamBodies: $streamBodies)->stream(llmRequest());
    $chunks = iterator_to_array($response->chunks, false);

    expect($handler->getLastOptions()['stream'])->toBe($streamBodies)
        ->and(count($chunks))->toBeGreaterThan(1)
        ->and(implode('', $chunks))->toBe(str_repeat('data: x' . "\n\n", 3000));
})->with([true, false]);

it('reports a lost connection without a word of what the client threw', function (): void {
    $handler = new MockHandler([new ConnectException('could not reach with Bearer ' . TRANSPORT_KEY, new PsrRequest('GET', 'https://x.example.test'))]);

    expect(failureOf(fn() => transport($handler)->send(llmRequest())))->toBe(TransportFailure::ConnectionFailed);
});

it('tells a timeout of the call from a timeout of the attempt or of the connection', function (?float $cap, float $totalTime, TransportFailure $expected): void {
    $timedOut = new ConnectException('timed out', new PsrRequest('GET', 'https://x.example.test'), null, ['errno' => 28, 'total_time' => $totalTime]);
    $handler = new MockHandler([$timedOut]);

    expect(failureOf(fn() => transport($handler, attemptCap: $cap)->send(llmRequest(30.0))))->toBe($expected);
})->with([
    'the call ran out of time' => [null, 30.0, TransportFailure::TimedOut],
    'the attempt ran into its cap while the call had time left' => [5.0, 5.0, TransportFailure::ConnectionFailed],
    'the connection could not be made in time' => [null, 10.0, TransportFailure::ConnectionFailed],
]);

it('turns an error of the client into a fault that names only its class', function (): void {
    $handler = new MockHandler([fn() => throw new TypeError('broken with Bearer ' . TRANSPORT_KEY)]);

    try {
        transport($handler)->send(llmRequest());
        throw new RuntimeException('No fault.');
    } catch (ForeignFault $fault) {
        expect($fault->getMessage())->toBe('The HTTP client failed with an error of class TypeError.')
            ->and((string) $fault)->not->toContain(TRANSPORT_KEY)
            ->and($fault->getPrevious())->toBeNull();
    }
});

it('ends an attempt the outbound rule refuses as blocked, before the sign-in is added', function (): void {
    $handler = new MockHandler([new Response(200)]);
    $rule = new RecordingRule(fn(RequestInterface $request, array $options) => throw new RequestRefused('private address'));

    expect(failureOf(fn() => transport($handler, $rule)->send(llmRequest())))->toBe(TransportFailure::Blocked)
        ->and($handler->count())->toBe(1);
});

it('lets anything else the rule throws pass unchanged', function (): void {
    $own = new DomainException('the per-minute ceiling of the application');
    $rule = new RecordingRule(fn(RequestInterface $request, array $options) => throw $own);

    expect(fn() => transport(new MockHandler([new Response(200)]), $rule)->send(llmRequest()))->toThrow($own);
});

it('passes the options the rule sets to the handler', function (): void {
    $handler = new MockHandler([new Response(200)]);
    $rule = new RecordingRule(fn(RequestInterface $request, array $options) => [$request, [...$options, 'curl' => [CURLOPT_RESOLVE => ['llm.example.test:443:203.0.113.7']]]]);

    transport($handler, $rule)->send(llmRequest());

    expect($handler->getLastOptions()['curl'])->toBe([CURLOPT_RESOLVE => ['llm.example.test:443:203.0.113.7']]);
});

it('refuses a request whose address or Host header changed above the sign-in, and sends nothing', function (Closure $change): void {
    $handler = new MockHandler([new Response(200)]);
    $rule = new RecordingRule(fn(RequestInterface $request, array $options) => [$change($request), $options]);

    expect(failureOf(fn() => transport($handler, $rule)->send(llmRequest())))->toBe(TransportFailure::Blocked)
        ->and($handler->count())->toBe(1);
})->with([
    'another host' => [fn(RequestInterface $request) => $request->withUri($request->getUri()->withHost('elsewhere.example.test'))],
    'another path' => [fn(RequestInterface $request) => $request->withUri($request->getUri()->withPath('/other'))],
    'another Host header' => [fn(RequestInterface $request) => $request->withHeader('Host', 'elsewhere.example.test')],
]);

it('lets a stray request in a test of the application pass as Laravel throws it', function (): void {
    Http::preventStrayRequests();
    $transport = new LaravelTransport(app(Factory::class), new RecordingRule());

    expect(fn() => $transport->send(llmRequest()))->toThrow(Illuminate\Http\Client\StrayRequestException::class);
});
