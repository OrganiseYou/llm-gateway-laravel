<?php

declare(strict_types=1);

use OrganiseYou\LlmGateway\Contract\Credentials\BearerKey;
use OrganiseYou\LlmGateway\Contract\Gateway;
use OrganiseYou\LlmGateway\Contract\GatewayException;
use OrganiseYou\LlmGateway\Contract\Message;
use OrganiseYou\LlmGateway\Contract\Request;
use OrganiseYou\LlmGateway\Testing\FakeGateway;
use OrganiseYou\LlmGatewayLaravel\Catalogue\UnknownEntry;
use OrganiseYou\LlmGatewayLaravel\LlmGateways;
use OrganiseYou\LlmGatewayLaravel\Testing\FakeLlmGateways;

it('binds LlmGateways and Gateway to one FakeGateway in one call', function (): void {
    $fake = FakeLlmGateways::bind(app())->willAnswerText('Hello.');

    $gateway = app(LlmGateways::class)->make('mistral', new BearerKey('test-key-not-a-real-one'));

    expect($gateway)->toBe($fake)
        ->and(app(Gateway::class))->toBe($fake)
        ->and($gateway->complete(new Request('example-large-1', [Message::user('Hi.')], 30.0))->text)->toBe('Hello.');
});

it('takes a FakeGateway the test made itself', function (): void {
    $own = new FakeGateway();

    expect(FakeLlmGateways::bind(app(), $own))->toBe($own);
});

it('still checks the entry, the base URL and the settings as the real one does', function (): void {
    FakeLlmGateways::bind(app());
    $gateways = app(LlmGateways::class);

    expect(fn() => $gateways->make('nonexistent', new BearerKey('k')))->toThrow(UnknownEntry::class)
        ->and(fn() => $gateways->make('mistral', new BearerKey('k'), 'https://elsewhere.example.test'))
        ->toThrow(GatewayException::class, 'not_configured');
});

it('needs no outbound rule and no network', function (): void {
    FakeLlmGateways::bind(app());

    expect(app(LlmGateways::class)->make('claude', new BearerKey('k')))->toBeInstanceOf(FakeGateway::class);
});
