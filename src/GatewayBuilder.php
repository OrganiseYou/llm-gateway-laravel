<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Factory;
use OrganiseYou\LlmGateway\Contract\Credentials\Credentials;
use OrganiseYou\LlmGateway\Contract\Gateway;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\GatewayConfig;
use OrganiseYou\LlmGateway\GatewayFactory;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\Events\AttemptEvents;
use OrganiseYou\LlmGatewayLaravel\Redaction\RedactsSecrets;
use OrganiseYou\LlmGatewayLaravel\Time\LaravelClock;
use OrganiseYou\LlmGatewayLaravel\Transport\LaravelTransport;
use OrganiseYou\LlmGatewayLaravel\Transport\MissingOutboundRule;
use OrganiseYou\LlmGatewayLaravel\Transport\OutboundRule;
use SensitiveParameter;

/**
 * The real LlmGateways: the entry from the catalogue, the transport on Laravel's HTTP client with the application's
 * outbound rule, the attempt events, the clock on Laravel's Sleep, and the redactor told the secrets first.
 */
final readonly class GatewayBuilder implements LlmGateways
{
    public function __construct(
        private Container $container,
        private Catalogue $catalogue,
        private BridgeConfig $config,
    ) {}

    public function make(
        string $entryId,
        #[SensitiveParameter]
        Credentials $credentials,
        #[SensitiveParameter]
        ?string $baseUrl = null,
        array $settings = [],
        ?RetryPolicy $retry = null,
    ): Gateway {
        $preset = $this->catalogue->preset($entryId);
        $transport = $this->transport();

        $config = new GatewayConfig(
            $retry ?? $this->config->retry,
            $baseUrl,
            $settings,
            new AttemptEvents($this->container->make(Dispatcher::class)),
            new LaravelClock(),
        );

        // Checked before the redactor hears of the secrets: a gateway that cannot be built has no request.
        GatewayFactory::resolveBaseUrl($preset, $config);

        $redactor = $this->container->make(RedactsSecrets::class);
        foreach ($credentials->secrets() as $secret) {
            $redactor->remember($secret);
        }

        return GatewayFactory::create($preset, $credentials, $transport, $config);
    }

    public function resolveBaseUrl(
        string $entryId,
        #[SensitiveParameter]
        ?string $baseUrl = null,
        array $settings = [],
    ): string {
        return GatewayFactory::resolveBaseUrl(
            $this->catalogue->preset($entryId),
            new GatewayConfig(RetryPolicy::none(), $baseUrl, $settings),
        );
    }

    private function transport(): LaravelTransport
    {
        $rule = null;
        if ($this->container->bound(OutboundRule::class)) {
            $rule = $this->container->make(OutboundRule::class);
        } elseif ($this->config->requireOutboundRule) {
            throw new MissingOutboundRule();
        }

        return new LaravelTransport(
            $this->container->make(Factory::class),
            $rule,
            $this->config->connectTimeoutSeconds,
            $this->config->attemptTimeoutSeconds,
            $this->config->streamBodies,
        );
    }
}
