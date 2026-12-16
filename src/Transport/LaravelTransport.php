<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Transport;

use Error;
use Generator;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Uri;
use Illuminate\Http\Client\Factory;
use InvalidArgumentException;
use OrganiseYou\LlmGateway\Contract\ForeignFault;
use OrganiseYou\LlmGateway\Transport\HttpRequest;
use OrganiseYou\LlmGateway\Transport\HttpResponse;
use OrganiseYou\LlmGateway\Transport\HttpStreamResponse;
use OrganiseYou\LlmGateway\Transport\Transport;
use OrganiseYou\LlmGateway\Transport\TransportException;
use OrganiseYou\LlmGateway\Transport\TransportFailure;
use OrganiseYou\LlmGatewayLaravel\Transport\Internal\SendFailed;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use SensitiveParameter;
use Throwable;

/**
 * The library's transport on Laravel's HTTP client, so Http::fake(), Http::preventStrayRequests() and the global
 * middleware of the application see every request.
 *
 * Every attempt: the request exactly as the library built it; redirects off (a 3xx is the failure "redirected" and
 * no second request is made); every other status returned as a response; no proxy; no cookies; a connect timeout and
 * a timeout of the attempt. Above the point where the sign-in headers are added, Laravel's client, its events, its
 * fakes, its recorder and the application's outbound rule see "[secret]" in their place; the headers are added by the
 * innermost middleware, which also refuses a request whose address or Host header something above it changed.
 * Nothing the HTTP client throws below that point leaves the transport: only the kind of failure does.
 *
 * The connection is opened by Laravel's client, never by this package. Builds a new client per attempt and keeps
 * nothing between two.
 */
final readonly class LaravelTransport implements Transport
{
    public const string MASK = '[secret]';

    private const int CHUNK_BYTES = 8192;

    /** A read that gives nothing while the body has not ended, this often in a row, counts as a lost connection. */
    private const int EMPTY_READS = 3;

    /** cURL's code for "the time ran out". */
    private const int CURL_TIMED_OUT = 28;

    /**
     * @param ?OutboundRule $rule the application's rule; null only when the config allows a gateway without one
     * @param float $connectTimeoutSeconds the longest time to make the connection
     * @param float|null $attemptTimeoutSeconds the longest time of one attempt, below the time left of the call; null
     *                                         for none. An attempt that runs into it while the call had time left
     *                                         is a lost connection, which the library tries again
     * @param bool $streamBodies whether a stream hands out the body as it arrives (Guzzle's PHP stream handler, which
     *                           needs allow_url_fopen); false reads the whole body first (cURL), which an outbound
     *                           rule that pins the address through cURL needs
     * @param callable|null $handler the Guzzle handler under everything: null for Guzzle's default. For tests
     */
    public function __construct(
        private Factory $http,
        private ?OutboundRule $rule,
        private float $connectTimeoutSeconds = 10.0,
        private ?float $attemptTimeoutSeconds = null,
        private bool $streamBodies = true,
        private mixed $handler = null,
    ) {}

    public function send(HttpRequest $request): HttpResponse
    {
        [$status, $headers, $body] = $this->exchange($request, false);

        $content = '';
        foreach ($this->read($body) as $chunk) {
            $content .= $chunk;
        }

        return new HttpResponse($status, $headers, $content);
    }

    public function stream(HttpRequest $request): HttpStreamResponse
    {
        [$status, $headers, $body] = $this->exchange($request, $this->streamBodies);

        return new HttpStreamResponse($status, $headers, $this->read($body));
    }

    /**
     * @return array{int, array<string, string>, StreamInterface}
     *
     * @throws TransportException
     */
    private function exchange(HttpRequest $request, bool $stream): array
    {
        $own = $request->timeoutSeconds;
        $limit = $this->attemptTimeoutSeconds === null ? $own : min($own, $this->attemptTimeoutSeconds);
        $capped = $limit < $own;

        $pending = $this->http->createPendingRequest();
        if ($this->handler !== null) {
            $pending->setHandler($this->handler);
        }
        $stack = $pending->buildHandlerStack();
        if ($this->rule !== null) {
            $stack->push($this->rule->middleware(), 'llm-gateway.outbound-rule');
        }
        $stack->push(self::signIn($request), 'llm-gateway.sign-in');
        $client = $pending->createClient($stack);

        $failure = null;
        $foreign = null;

        try {
            $response = $client->send(self::masked($request), [
                'allow_redirects' => false,
                'http_errors' => false,
                'cookies' => false,
                'proxy' => '',
                'decode_content' => true,
                'stream' => $stream,
                'timeout' => $limit,
                'read_timeout' => $limit,
                'connect_timeout' => min($this->connectTimeoutSeconds, $limit),
                // What Laravel's own handlers and fakes read from every request.
                'laravel_data' => [],
                'on_stats' => static function (): void {},
            ]);
        } catch (RequestRefused) {
            $failure = TransportFailure::Blocked;
        } catch (SendFailed $failed) {
            $foreign = $failed->errorClass;
            $failure = match (true) {
                $failed->failure !== TransportFailure::TimedOut => $failed->failure,
                // The time of the attempt ran out, and the call had more: a lost connection, tried again.
                $capped || ! $failed->hitTimeLimit => TransportFailure::ConnectionFailed,
                default => TransportFailure::TimedOut,
            };
        }
        // Anything else was thrown above the sign-in, by the outbound rule, the application's middleware or
        // Laravel's fakes (a stray request): it passes unchanged.

        if ($foreign !== null) {
            throw self::fault($foreign);
        }
        if ($failure !== null || ! isset($response)) {
            throw new TransportException($failure ?? TransportFailure::ConnectionFailed);
        }

        return $this->head($response);
    }

    /**
     * @return array{int, array<string, string>, StreamInterface}
     */
    private function head(ResponseInterface $response): array
    {
        $body = $response->getBody();
        $status = $response->getStatusCode();
        if ($status >= 300 && $status <= 399) {
            self::close($body);

            throw new TransportException(TransportFailure::Redirected);
        }

        try {
            $checked = new HttpResponse($status, $response->getHeaders());
        } catch (InvalidArgumentException) {
            self::close($body);

            throw new TransportException(TransportFailure::ConnectionFailed);
        }

        return [$checked->status, $checked->headers, $body];
    }

    /**
     * The request as everything above the sign-in sees it: the secret headers hold the mask.
     */
    private static function masked(HttpRequest $request): RequestInterface
    {
        $headers = $request->headers;
        foreach (array_keys($request->secretHeaders) as $name) {
            $headers[$name] = self::MASK;
        }

        return new PsrRequest($request->method, $request->url, $headers, $request->body === '' ? null : $request->body);
    }

    /**
     * The innermost middleware: refuses a request whose address or Host header changed above it, adds the sign-in
     * headers, and lets nothing of what the handler below throws or rejects with leave unwrapped.
     */
    private static function signIn(HttpRequest $request): callable
    {
        $uri = (string) new Uri($request->url);
        $secrets = $request->secretHeaders;

        return static fn(callable $handler): callable => static function (RequestInterface $psr, array $options) use ($handler, $uri, $secrets): PromiseInterface {
            $authority = $psr->getUri()->getHost() . ($psr->getUri()->getPort() === null ? '' : ':' . $psr->getUri()->getPort());
            if ((string) $psr->getUri() !== $uri || $psr->getHeaderLine('Host') !== $authority) {
                throw new RequestRefused();
            }

            foreach ($secrets as $name => $secret) {
                $psr = $psr->withHeader($name, $secret->reveal());
            }

            try {
                $promise = $handler($psr, $options);
            } catch (Throwable $thrown) {
                $failed = self::failed($thrown, (float) ($options['timeout'] ?? 0.0));
                unset($thrown, $psr);

                return Create::rejectionFor($failed);
            }
            unset($psr);

            return Create::promiseFor($promise)->then(
                null,
                static fn(mixed $reason): PromiseInterface => Create::rejectionFor(self::failed($reason, (float) ($options['timeout'] ?? 0.0))),
            );
        };
    }

    /**
     * What was thrown below the sign-in, without a word of it.
     */
    private static function failed(#[SensitiveParameter] mixed $reason, float $limit): SendFailed
    {
        if ($reason instanceof Error) {
            return new SendFailed(null, false, $reason::class);
        }
        if ($reason instanceof ConnectException && ($reason->getHandlerContext()['errno'] ?? null) === self::CURL_TIMED_OUT) {
            // cURL says "time ran out" for the connect timeout too; the whole time counts only when it was used up.
            $total = $reason->getHandlerContext()['total_time'] ?? null;
            $hit = ! is_float($total) && ! is_int($total) || $total >= $limit * 0.95;

            return new SendFailed(TransportFailure::TimedOut, $hit);
        }

        return new SendFailed(TransportFailure::ConnectionFailed);
    }

    /**
     * The body in pieces of at most 8192 bytes, until its end; closed when the reading ends, breaks or is given up.
     *
     * @return Generator<int, string, mixed, void>
     *
     * @throws TransportException
     */
    private function read(StreamInterface $body): Generator
    {
        $foreign = null;

        try {
            $emptyReads = 0;
            if ($body->isSeekable() && $body->tell() !== 0) {
                $body->rewind();
            }
            while (true) {
                $chunk = $body->eof() ? '' : $body->read(self::CHUNK_BYTES);
                if ($chunk !== '') {
                    $emptyReads = 0;
                    yield $chunk;

                    continue;
                }
                if ($body->eof()) {
                    return;
                }
                if (++$emptyReads >= self::EMPTY_READS) {
                    break;
                }
            }
        } catch (Throwable $thrown) {
            // Dropped: what a body throws can name the request.
            $foreign = $thrown instanceof Error ? $thrown::class : null;
            unset($thrown);
        } finally {
            self::close($body);
        }

        if ($foreign !== null) {
            throw self::fault($foreign);
        }

        throw new TransportException(TransportFailure::ConnectionFailed);
    }

    private static function close(StreamInterface $body): void
    {
        try {
            $body->close();
        } catch (Throwable) {
            // Nothing more to read either way.
        }
    }

    /**
     * @param class-string $class
     */
    private static function fault(string $class): ForeignFault
    {
        // An anonymous class carries the path of its file after a null byte.
        $name = strstr($class, "\0", true);

        return new ForeignFault('The HTTP client failed with an error of class ' . ($name === false ? $class : $name) . '.');
    }
}
