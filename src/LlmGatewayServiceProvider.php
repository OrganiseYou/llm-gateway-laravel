<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\Console\CheckConnectionCommand;
use OrganiseYou\LlmGatewayLaravel\Redaction\NoRedaction;
use OrganiseYou\LlmGatewayLaravel\Redaction\RedactsSecrets;

/**
 * Wires the package: the config, the catalogue, LlmGateways, the default redactor and the check command. Binds no
 * outbound rule: that is the application's, and without one no gateway is built. Nothing here is a singleton that
 * holds what one call learned: the catalogue and the config are built anew on every resolve.
 */
final class LlmGatewayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__) . '/config/llm-gateway.php', 'llm-gateway');

        $this->app->bind(BridgeConfig::class, static fn(Application $app): BridgeConfig => BridgeConfig::fromArray(self::config($app)));

        $this->app->bind(Catalogue::class, static function (Application $app): Catalogue {
            $config = self::config($app);
            $entries = $config['entries'] ?? [];
            $custom = $config['custom_entries'] ?? [];
            if (! is_array($entries) || ! is_array($custom)) {
                throw new InvalidConfig('llm-gateway.entries and llm-gateway.custom_entries must be arrays.');
            }

            return new Catalogue($entries, $custom);
        });

        $this->app->bind(LlmGateways::class, GatewayBuilder::class);
        $this->app->bindIf(RedactsSecrets::class, NoRedaction::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                dirname(__DIR__) . '/config/llm-gateway.php' => $this->app->configPath('llm-gateway.php'),
            ], 'llm-gateway-config');

            $this->commands([CheckConnectionCommand::class]);
        }
    }

    /**
     * @return array<mixed>
     */
    private static function config(Application $app): array
    {
        $config = $app->make(Repository::class)->get('llm-gateway', []);
        if (! is_array($config)) {
            throw new InvalidConfig('llm-gateway must be an array.');
        }

        return $config;
    }
}
