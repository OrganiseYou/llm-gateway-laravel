<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use OrganiseYou\LlmGatewayLaravel\BridgeConfig;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\InvalidConfig;
use OrganiseYou\LlmGatewayLaravel\LlmGatewayServiceProvider;
use OrganiseYou\LlmGatewayLaravel\Redaction\NoRedaction;
use OrganiseYou\LlmGatewayLaravel\Redaction\RedactsSecrets;
use OrganiseYou\LlmGatewayLaravel\Transport\OutboundRule;

it('merges its config, with every shipped entry on', function (): void {
    expect(app(Catalogue::class)->ids())->toBe(Catalogue::everyShippedEntry()->ids());

    $config = app(BridgeConfig::class);
    expect($config->retry->waitsSeconds)->toBe([1.0, 2.0, 4.0])
        ->and($config->retry->maxProviderWaitSeconds)->toBe(30.0)
        ->and($config->callTimeoutSeconds)->toBe(120.0)
        ->and($config->connectTimeoutSeconds)->toBe(10.0)
        ->and($config->attemptTimeoutSeconds)->toBeNull()
        ->and($config->streamBodies)->toBeTrue()
        ->and($config->requireOutboundRule)->toBeTrue();
});

it('publishes its config file', function (): void {
    expect(ServiceProvider::pathsToPublish(LlmGatewayServiceProvider::class, 'llm-gateway-config'))
        ->toBe([dirname(__DIR__, 2) . '/config/llm-gateway.php' => config_path('llm-gateway.php')]);
});

it('binds no outbound rule and a redactor that keeps nothing', function (): void {
    expect(app()->bound(OutboundRule::class))->toBeFalse()
        ->and(app(RedactsSecrets::class))->toBeInstanceOf(NoRedaction::class);
});

it('reads the config anew on every resolve', function (): void {
    config()->set('llm-gateway.entries', ['claude' => ['enabled' => true]]);
    config()->set('llm-gateway.transport.attempt_timeout_seconds', 60);

    expect(app(Catalogue::class)->ids())->toBe(['claude'])
        ->and(app(BridgeConfig::class)->attemptTimeoutSeconds)->toBe(60.0);
});

it('refuses a config it cannot read, naming the key', function (string $key, mixed $value, string $message): void {
    config()->set('llm-gateway.' . $key, $value);

    expect(fn() => app(BridgeConfig::class))->toThrow(InvalidConfig::class, $message);
})->with([
    ['retry.waits', 'often', 'llm-gateway.retry.waits must be a list of seconds.'],
    ['retry.waits', [-1.0], 'llm-gateway.retry is refused'],
    ['retry.max_provider_wait', '30', 'llm-gateway.retry.max_provider_wait must be a number of seconds.'],
    ['timeouts.call', 0, 'llm-gateway.timeouts.call must be a number of seconds above 0.'],
    ['transport.stream_bodies', 'yes', 'llm-gateway.transport.stream_bodies must be true or false.'],
]);

it('registers the check command', function (): void {
    command('list')->expectsOutputToContain('llm-gateway:check')->assertExitCode(0);
});
