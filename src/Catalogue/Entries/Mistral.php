<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiCompatible\ChatCompletionsAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `mistral` of the library's docs/design/adapters.md, section 9, row 13: Mistral's hosted API at its global
 * address.
 *
 * Every value comes from the library's docs/providers/mistral.md (read on 2026-11-27) and the library's design.
 *
 * Copied one to one from tests/Presets/Mistral.php of organiseyou/llm-gateway 0.1.0, where the library proves it (the
 * library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds, whatYouNeed()
 * and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to the library's
 * copy, so a change of a fact is made in the library first.
 */
final readonly class Mistral implements Definition
{
    /**
     * The options of row 13: the field `max_tokens`, the word `any` for "must call some tool", the name on a tool
     * result, the content list as the carrier of reasoning, and a stream that is not asked for its usage.
     */
    public const array OPTIONS = [
        'max_tokens_field' => 'max_tokens',
        'required_word' => 'any',
        'tool_result_name' => true,
        'reasoning_carrier' => 'content_entries',
        'stream_usage' => 'unasked',
        'single_tool_call' => 'native',
    ];

    public static function preset(): Preset
    {
        return new Preset(
            id: 'mistral',
            label: 'Mistral',
            description: 'Mistral\'s hosted API at its global address; you need an API key, made in the Studio console (console.mistral.ai) under "API Keys", which has an expiry date.',
            adapter: ChatCompletionsAdapter::class,
            baseUrlRule: BaseUrlRule::Fixed,
            defaultBaseUrl: 'https://api.mistral.ai/v1',
            credentialKinds: [CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'No processing location is committed on this address: "Mistral does not commit to a specific inference location for requests sent to this endpoint." Processing in the EU is committed only on the EU address.',
            dataLocationSource: 'https://docs.mistral.ai/inference/regional-inference',
            sendsNoStoreOption: false,
            adapterOptions: self::OPTIONS,
            storageNote: 'No request option against storing: zero data retention is an account setting, "available only with pay-as-you-go and only for stateless API calls", asked from Mistral\'s support; Mistral\'s help-centre articles on training add that on the free mode input and output may be used for training unless that is switched off in the Admin panel.',
            storageNoteSource: 'https://help.mistral.ai/en/articles/347612-can-i-activate-zero-data-retention-zdr',
        );
    }

    public static function whatYouNeed(): string
    {
        return 'An API key, made in the Studio console (console.mistral.ai) under "API Keys"; it has an expiry date. The address is fixed. The model: a name from the model list your key gives.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
