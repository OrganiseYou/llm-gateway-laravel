<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Tests;

use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;
use OrganiseYou\LlmGatewayLaravel\LlmGatewayServiceProvider;

/**
 * A Laravel 12 application with this package installed. No request reaches a network: every HTTP request that a
 * test did not fake throws.
 */
abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [LlmGatewayServiceProvider::class];
    }
}
