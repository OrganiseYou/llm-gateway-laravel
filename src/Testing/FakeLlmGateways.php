<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Testing;

use Illuminate\Contracts\Container\Container;
use OrganiseYou\LlmGateway\Contract\Credentials\Credentials;
use OrganiseYou\LlmGateway\Contract\Gateway;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\GatewayConfig;
use OrganiseYou\LlmGateway\GatewayFactory;
use OrganiseYou\LlmGateway\Testing\FakeGateway;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\LlmGateways;
use SensitiveParameter;

/**
 * LlmGateways for the tests of an application: every make() gives the one FakeGateway of the test, so no adapter,
 * no transport and no network is used. The entry id, the base URL and the settings are still checked against the
 * catalogue as the real one checks them, so a test sees the configuration errors production would see. The
 * credentials are checked for nothing and kept nowhere.
 *
 * Holds the fake and the list of what was asked: the state of one test, on purpose.
 */
final class FakeLlmGateways implements LlmGateways
{
    /** @var list<array{entryId: string, baseUrl: ?string, settings: array<string, string>}> */
    private array $made = [];

    public function __construct(
        private readonly Catalogue $catalogue,
        public readonly FakeGateway $gateway = new FakeGateway(),
    ) {}

    /**
     * Binds LlmGateways and the library's Contract\Gateway to one FakeGateway, in one call, and gives it back for
     * scripting: `$fake = FakeLlmGateways::bind($this->app)->willAnswerText('Hello.');`
     */
    public static function bind(Container $container, FakeGateway $gateway = new FakeGateway()): FakeGateway
    {
        $fake = new self($container->make(Catalogue::class), $gateway);
        $container->instance(LlmGateways::class, $fake);
        $container->instance(self::class, $fake);
        $container->instance(Gateway::class, $gateway);

        return $gateway;
    }

    public function make(
        string $entryId,
        #[SensitiveParameter]
        Credentials $credentials,
        #[SensitiveParameter]
        ?string $baseUrl = null,
        array $settings = [],
        ?RetryPolicy $retry = null,
    ): Gateway {
        $this->resolveBaseUrl($entryId, $baseUrl, $settings);
        $this->made[] = ['entryId' => $entryId, 'baseUrl' => $baseUrl, 'settings' => $settings];

        return $this->gateway;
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

    /**
     * What make() was asked for, in order: the entry id, the base URL and the settings; never the credentials.
     *
     * @return list<array{entryId: string, baseUrl: ?string, settings: array<string, string>}>
     */
    public function made(): array
    {
        return $this->made;
    }
}
