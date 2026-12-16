<?php

declare(strict_types=1);

use OrganiseYou\LlmGateway\Adapter\OpenAiCompatible\ChatCompletionsAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Mistral;
use OrganiseYou\LlmGatewayLaravel\Catalogue\UnknownEntry;
use OrganiseYou\LlmGatewayLaravel\InvalidConfig;

final readonly class ExampleOwnEntry implements Definition
{
    public static function preset(): Preset
    {
        return new Preset(
            id: 'example-own',
            label: 'Example own server',
            description: 'A server of the example company.',
            adapter: ChatCompletionsAdapter::class,
            baseUrlRule: BaseUrlRule::Fixed,
            defaultBaseUrl: 'https://llm.example.test/v1',
            credentialKinds: [CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'not stated',
            dataLocationSource: null,
            sendsNoStoreOption: false,
        );
    }

    public static function whatYouNeed(): string
    {
        return 'A key of the example server.';
    }

    public static function factsRead(): string
    {
        return '2026-12-16';
    }
}

/**
 * @param list<string> $ids
 * @return array<string, array{enabled: bool}>
 */
function switchedOn(array $ids): array
{
    return array_fill_keys($ids, ['enabled' => true]);
}

it('lists the shipped entries in the order of the library\'s design, section 9', function (): void {
    expect(Catalogue::everyShippedEntry()->ids())->toBe([
        'openai', 'openai-eu', 'claude', 'gemini', 'vertex-ai', 'vertex-ai-eu', 'cohere', 'aleph-alpha', 'silo-ai',
        'lighton', 'pleias', 'mistral', 'mistral-eu', 'stackit', 'grok', 'kimi', 'kimi-cn', 'lm-studio',
        'openai-compatible',
    ]);
});

it('says per entry what the customer needs, and when its facts were read', function (): void {
    foreach (Catalogue::everyShippedEntry()->entries() as $entry) {
        expect(strlen($entry->whatYouNeed))->toBeGreaterThan(40, $entry->id())
            ->and($entry->factsRead)->toMatch('/^2026-1[12]-\d{2}$/');
    }
});

it('holds the entry "other, OpenAI-compatible": a base URL the customer must give, an optional key', function (): void {
    $preset = Catalogue::everyShippedEntry()->preset('openai-compatible');

    expect($preset->label)->toBe('Other, OpenAI-compatible')
        ->and($preset->baseUrlRule)->toBe(BaseUrlRule::CustomerMust)
        ->and($preset->credentialKinds)->toBe([CredentialKind::None, CredentialKind::BearerKey]);
});

it('finds only the entries that are switched on, and never answers with another', function (): void {
    $catalogue = new Catalogue(['mistral' => ['enabled' => true], 'mistral-eu' => ['enabled' => false]]);

    expect($catalogue->ids())->toBe(['mistral'])
        ->and($catalogue->find('mistral')?->preset)->toEqual(Mistral::preset())
        ->and($catalogue->find('mistral-eu'))->toBeNull()
        ->and($catalogue->find('claude'))->toBeNull()
        ->and(fn() => $catalogue->get('mistral-eu'))->toThrow(UnknownEntry::class, 'The catalogue has no entry mistral-eu that is switched on.')
        ->and(fn() => $catalogue->preset('Mistral'))->toThrow(UnknownEntry::class);
});

it('keeps the shipped order whatever the order of the config', function (): void {
    expect((new Catalogue(switchedOn(['mistral', 'claude', 'openai'])))->ids())->toBe(['openai', 'claude', 'mistral']);
});

it('lays the options of the config over the entry\'s own', function (): void {
    $catalogue = new Catalogue(['mistral' => ['enabled' => true, 'options' => ['stream_usage' => 'on_request', 'structured_output' => 'emulated']]]);
    $preset = $catalogue->preset('mistral');

    expect($preset->adapterOptions)->toBe([...Mistral::OPTIONS, 'stream_usage' => 'on_request', 'structured_output' => 'emulated'])
        ->and($preset->withAdapterOptions(Mistral::OPTIONS))->toEqual(Mistral::preset()->withAdapterOptions(['structured_output' => 'emulated']));
});

it('adds the application\'s own entries after the shipped ones', function (): void {
    $catalogue = new Catalogue(switchedOn(['mistral']), [ExampleOwnEntry::class]);

    expect($catalogue->ids())->toBe(['mistral', 'example-own'])
        ->and($catalogue->get('example-own')->whatYouNeed)->toBe('A key of the example server.')
        ->and($catalogue->get('example-own')->definition)->toBe(ExampleOwnEntry::class);
});

it('refuses a config it cannot read', function (array $entries, array $custom, string $message): void {
    expect(fn() => new Catalogue($entries, $custom))->toThrow(InvalidConfig::class, $message);
})->with([
    'an id that is not shipped' => [['mistral-us' => ['enabled' => true]], [], 'llm-gateway.entries names an entry that is not shipped: mistral-us.'],
    'an id that is no id' => [[0 => ['enabled' => true]], [], 'llm-gateway.entries names an entry that is not shipped.'],
    'a setting that is no array' => [['mistral' => true], [], 'llm-gateway.entries.mistral must be an array'],
    'enabled that is no boolean' => [['mistral' => ['enabled' => 'yes']], [], 'llm-gateway.entries.mistral.enabled must be true or false.'],
    'options that are no array' => [['mistral' => ['enabled' => true, 'options' => 'x']], [], 'llm-gateway.entries.mistral.options must be an array.'],
    'an option the preset refuses' => [['mistral' => ['enabled' => true, 'options' => [3 => 'x']]], [], 'llm-gateway.entries.mistral.options is refused'],
    'a class that is no definition' => [[], [stdClass::class], 'llm-gateway.custom_entries must list classes'],
    'an own entry with a shipped id' => [[], [Mistral::class], 'llm-gateway.custom_entries holds the id mistral'],
]);
