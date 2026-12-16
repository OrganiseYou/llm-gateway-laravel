<?php

declare(strict_types=1);

use OrganiseYou\LlmGatewayLaravel\Tests\TestCase;

// The tests that need a Laravel application run on Testbench; the catalogue, contract and architecture tests need
// none.
pest()->extend(TestCase::class)->in('Feature');

/**
 * An artisan command in a test, as the pending command whose output and exit code the test states.
 *
 * @param array<string, mixed> $parameters
 */
function command(string $name, array $parameters = []): Illuminate\Testing\PendingCommand
{
    $pending = Pest\Laravel\artisan($name, $parameters);
    if (! $pending instanceof Illuminate\Testing\PendingCommand) {
        throw new LogicException('The test application does not mock the console.');
    }

    return $pending;
}
