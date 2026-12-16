<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel;

use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use Throwable;

/**
 * The values of config/llm-gateway.php other than the catalogue, checked. It holds no key: the config file has
 * none.
 */
final readonly class BridgeConfig
{
    public function __construct(
        public RetryPolicy $retry,
        public float $callTimeoutSeconds = 120.0,
        public float $connectTimeoutSeconds = 10.0,
        public ?float $attemptTimeoutSeconds = null,
        public bool $streamBodies = true,
        public bool $requireOutboundRule = true,
    ) {
        foreach (['timeouts.call' => $callTimeoutSeconds, 'transport.connect_timeout_seconds' => $connectTimeoutSeconds, 'transport.attempt_timeout_seconds' => $attemptTimeoutSeconds] as $key => $seconds) {
            if ($seconds !== null && (! is_finite($seconds) || $seconds <= 0.0)) {
                throw new InvalidConfig('llm-gateway.' . $key . ' must be a number of seconds above 0.');
            }
        }
    }

    /**
     * @param array<mixed> $config the array of config('llm-gateway')
     *
     * @throws InvalidConfig
     */
    public static function fromArray(array $config): self
    {
        $retry = self::array($config, 'retry');
        $timeouts = self::array($config, 'timeouts');
        $transport = self::array($config, 'transport');

        $waits = $retry['waits'] ?? [];
        if (! is_array($waits) || ! array_is_list($waits)) {
            throw new InvalidConfig('llm-gateway.retry.waits must be a list of seconds.');
        }
        try {
            $policy = new RetryPolicy(
                array_map(static fn(mixed $wait): float => self::seconds($wait, 'retry.waits'), $waits),
                self::seconds($retry['max_provider_wait'] ?? null, 'retry.max_provider_wait'),
            );
        } catch (InvalidConfig $invalid) {
            throw $invalid;
        } catch (Throwable) {
            throw new InvalidConfig('llm-gateway.retry is refused by the retry policy: every wait 0 or more, the longest provider wait 0 or more.');
        }

        $attempt = $transport['attempt_timeout_seconds'] ?? null;

        return new self(
            $policy,
            self::seconds($timeouts['call'] ?? 120.0, 'timeouts.call'),
            self::seconds($transport['connect_timeout_seconds'] ?? 10.0, 'transport.connect_timeout_seconds'),
            $attempt === null ? null : self::seconds($attempt, 'transport.attempt_timeout_seconds'),
            self::flag($transport['stream_bodies'] ?? true, 'transport.stream_bodies'),
            self::flag($transport['require_outbound_rule'] ?? true, 'transport.require_outbound_rule'),
        );
    }

    /**
     * @param array<mixed> $config
     * @return array<mixed>
     */
    private static function array(array $config, string $key): array
    {
        $value = $config[$key] ?? [];
        if (! is_array($value)) {
            throw new InvalidConfig('llm-gateway.' . $key . ' must be an array.');
        }

        return $value;
    }

    private static function seconds(mixed $value, string $key): float
    {
        if (! is_int($value) && ! is_float($value)) {
            throw new InvalidConfig('llm-gateway.' . $key . ' must be a number of seconds.');
        }

        return (float) $value;
    }

    private static function flag(mixed $value, string $key): bool
    {
        if (! is_bool($value)) {
            throw new InvalidConfig('llm-gateway.' . $key . ' must be true or false.');
        }

        return $value;
    }
}
