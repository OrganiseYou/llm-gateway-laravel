<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiResponses\ResponsesAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `grok` of the library's docs/design/adapters.md, section 9, row 17: xAI's API at its global address, on the
 * Responses adapter (decision G59, decided (a)).
 *
 * Every value comes from the library's docs/providers/grok.md (read on 2026-11-27, its section "The Responses format"
 * on 2026-12-16) and the library's design.
 *
 * Copied one to one from tests/Presets/Grok.php of organiseyou/llm-gateway 0.1.0, where the library proves it (the
 * library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds, whatYouNeed()
 * and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to the library's
 * copy, so a change of a fact is made in the library first.
 */
final readonly class Grok implements Definition
{
    /**
     * The options of row 17 (4.4.1): no `strict` on a tool, because none is documented and tool arguments are
     * "implicitly always `true`"; none on `text.format`, shown only in SDK examples; and tools together with a
     * response format, which the provider's structured-output guide sends in one request (decisions G172, G180).
     */
    public const array OPTIONS = [
        'tool_strict' => 'omit',
        'json_schema_strict' => 'omit',
        'tools_with_structured_output' => 'native',
    ];

    public static function preset(): Preset
    {
        return new Preset(
            id: 'grok',
            label: 'Grok (xAI)',
            description: 'Grok through xAI\'s API at its global address, in the Responses format; you need an API key of your team, made on the "API Keys" page of the xAI Console (console.x.ai).',
            adapter: ResponsesAdapter::class,
            baseUrlRule: BaseUrlRule::Fixed,
            defaultBaseUrl: 'https://api.x.ai/v1',
            credentialKinds: [CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'No processing location is promised on this address: "SpaceXSI may route requests between regions for capacity or reliability, so the processing location is not guaranteed."; xAI documents no EU address and no EU processing option (condensed reading).',
            dataLocationSource: 'https://docs.x.ai/developers/regions',
            sendsNoStoreOption: true,
            adapterOptions: self::OPTIONS,
            storageNote: 'The request option store: false is sent on every request, which keeps the request and the answer from being stored "for later retrieval" (xAI\'s Responses reference); it does not end the abuse auditing: "all API requests and responses are stored on our servers (encrypted at rest) for 30 days" and then deleted, and only Zero Data Retention, a setting of the whole team that a team admin switches on in the xAI Console, ends that storage; "SpaceXSI never trains on your API inputs or outputs without your explicit permission." (condensed reading).',
            storageNoteSource: 'https://docs.grok.com/developers/faq/security',
        );
    }

    public static function whatYouNeed(): string
    {
        return 'An API key of your team, made on the "API Keys" page of the xAI Console (console.x.ai). The address is fixed. The model: a name from the model list your key gives.';
    }

    public static function factsRead(): string
    {
        return '2026-12-16';
    }
}
