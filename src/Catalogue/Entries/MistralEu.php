<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiCompatible\ChatCompletionsAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `mistral-eu` of the library's docs/design/adapters.md, section 9, row 14: Mistral's hosted API at its EU
 * address. A second entry and not a setting of `mistral`, because one address cannot state its data location truthfully
 * (decision G73), and a setting must never choose the host (G43).
 *
 * Every value comes from the library's docs/providers/mistral.md (read on 2026-11-27) and the library's design.
 *
 * Copied one to one from tests/Presets/MistralEu.php of organiseyou/llm-gateway 0.1.0, where the library proves it (the
 * library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds, whatYouNeed()
 * and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to the library's
 * copy, so a change of a fact is made in the library first.
 */
final readonly class MistralEu implements Definition
{
    /** The options of row 14: those of row 13. */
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
            id: 'mistral-eu',
            label: 'Mistral, Europe',
            description: 'Mistral\'s hosted API at its EU address, at 1.1 times the list price; you need an API key from the Studio console (console.mistral.ai), and since the models can differ per region, ask the model list for what this address serves.',
            adapter: ChatCompletionsAdapter::class,
            baseUrlRule: BaseUrlRule::Fixed,
            defaultBaseUrl: 'https://api.eu.mistral.ai/v1',
            credentialKinds: [CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'Processed in data centres in EU and EFTA countries; "Regional inference does not make the Mistral control plane regional": account data, keys, billing and usage figures may be handled elsewhere.',
            dataLocationSource: 'https://docs.mistral.ai/inference/regional-inference',
            sendsNoStoreOption: false,
            adapterOptions: self::OPTIONS,
            storageNote: 'No request option against storing: zero data retention is an account setting, "available only with pay-as-you-go and only for stateless API calls", asked from Mistral\'s support; Mistral\'s help-centre articles on training add that on the free mode input and output may be used for training unless that is switched off in the Admin panel.',
            storageNoteSource: 'https://help.mistral.ai/en/articles/347612-can-i-activate-zero-data-retention-zdr',
        );
    }

    public static function whatYouNeed(): string
    {
        return 'An API key from the Studio console (console.mistral.ai). The address is fixed (api.eu.mistral.ai). The model: a name from the model list of this address, since the models can differ per region.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
