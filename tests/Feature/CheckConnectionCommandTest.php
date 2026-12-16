<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use OrganiseYou\LlmGateway\Contract\CheckResult;
use OrganiseYou\LlmGateway\Contract\CheckStatus;
use OrganiseYou\LlmGateway\Contract\ConnectionReport;
use OrganiseYou\LlmGateway\Contract\ErrorReason;
use OrganiseYou\LlmGatewayLaravel\Testing\FakeLlmGateways;
use OrganiseYou\LlmGatewayLaravel\Tests\Support\RecordingRule;
use OrganiseYou\LlmGatewayLaravel\Transport\OutboundRule;

const COMMAND_KEY = 'test-key-not-a-real-one';

function checkReport(CheckResult $signIn, CheckResult ...$rest): ConnectionReport
{
    $rest = array_pad($rest, 4, new CheckResult(CheckStatus::Yes));

    return new ConnectionReport($signIn, $rest[0], $rest[1], $rest[2], $rest[3], 'trace-check-1');
}

it('prints yes, no, not supported or not run per point, and succeeds when all passed', function (): void {
    FakeLlmGateways::bind(app())->withConnectionReport(checkReport(
        new CheckResult(CheckStatus::Yes),
        new CheckResult(CheckStatus::Yes),
        new CheckResult(CheckStatus::Yes),
        new CheckResult(CheckStatus::NotSupported),
        new CheckResult(CheckStatus::Yes),
    ));

    command('llm-gateway:check', ['entry' => 'mistral', 'model' => 'example-large-1', '--key' => COMMAND_KEY])
        ->expectsTable(['Point', 'Answer', 'Reason', 'Provider code', 'HTTP status'], [
            ['Sign-in', 'yes', '', '', ''],
            ['Model exists', 'yes', '', '', ''],
            ['Tool call', 'yes', '', '', ''],
            ['Structured answer', 'not supported', '', '', ''],
            ['Stream', 'yes', '', '', ''],
        ])
        ->expectsOutput('Trace id: trace-check-1')
        ->doesntExpectOutputToContain(COMMAND_KEY)
        ->assertExitCode(0);

    expect(app(FakeLlmGateways::class)->made())->toBe([['entryId' => 'mistral', 'baseUrl' => null, 'settings' => []]]);
});

it('asks for the key without echo when no option gives it, and fails on a no', function (): void {
    FakeLlmGateways::bind(app())->withConnectionReport(checkReport(
        new CheckResult(CheckStatus::No, ErrorReason::CredentialsRejected, 'invalid_key', 401),
        new CheckResult(CheckStatus::NotRun),
        new CheckResult(CheckStatus::NotRun),
        new CheckResult(CheckStatus::NotRun),
        new CheckResult(CheckStatus::NotRun),
    ));

    command('llm-gateway:check', ['entry' => 'claude', 'model' => 'example-messages-1'])
        ->expectsQuestion('The key or token', COMMAND_KEY)
        ->expectsTable(['Point', 'Answer', 'Reason', 'Provider code', 'HTTP status'], [
            ['Sign-in', 'no', 'credentials_rejected', 'invalid_key', 401],
            ['Model exists', 'not run', '', '', ''],
            ['Tool call', 'not run', '', '', ''],
            ['Structured answer', 'not run', '', '', ''],
            ['Stream', 'not run', '', '', ''],
        ])
        ->doesntExpectOutputToContain(COMMAND_KEY)
        ->assertExitCode(1);
});

it('passes the base URL and the settings, and refuses what the entry does not take', function (): void {
    FakeLlmGateways::bind(app())->withConnectionReport(checkReport(new CheckResult(CheckStatus::Yes)));

    command('llm-gateway:check', ['entry' => 'openai-compatible', 'model' => 'm', '--no-key' => true, '--base-url' => 'https://llm.example.test/v1'])
        ->assertExitCode(0);
    command('llm-gateway:check', ['entry' => 'vertex-ai', 'model' => 'm', '--key' => COMMAND_KEY, '--setting' => ['project=example-project', 'location=europe-west4']])
        ->assertExitCode(0);

    expect(app(FakeLlmGateways::class)->made())->toBe([
        ['entryId' => 'openai-compatible', 'baseUrl' => 'https://llm.example.test/v1', 'settings' => []],
        ['entryId' => 'vertex-ai', 'baseUrl' => null, 'settings' => ['project' => 'example-project', 'location' => 'europe-west4']],
    ]);

    command('llm-gateway:check', ['entry' => 'mistral', 'model' => 'm', '--no-key' => true])
        ->expectsOutput('The entry mistral does not accept this way of signing in.')
        ->assertExitCode(2);
    command('llm-gateway:check', ['entry' => 'nonexistent', 'model' => 'm', '--key' => COMMAND_KEY])
        ->expectsOutput('The catalogue has no entry nonexistent that is switched on.')
        ->assertExitCode(2);
    command('llm-gateway:check', ['entry' => 'mistral', 'model' => 'm', '--key' => COMMAND_KEY, '--base-url' => 'https://elsewhere.example.test'])
        ->expectsOutputToContain('Not checked: not_configured')
        ->assertExitCode(1);
});

it('runs the library\'s check through the real transport, and prints no key when the provider refuses it', function (): void {
    app()->instance(OutboundRule::class, new RecordingRule());
    Http::fake(['api.mistral.ai/*' => Http::response('{"message":"Unauthorized ' . COMMAND_KEY . '"}', 401)]);

    command('llm-gateway:check', ['entry' => 'mistral', 'model' => 'example-large-1', '--key' => COMMAND_KEY, '--timeout' => 5])
        ->expectsOutputToContain('credentials_rejected')
        ->doesntExpectOutputToContain(COMMAND_KEY)
        ->assertExitCode(1);

    Http::assertSentCount(1);
});
