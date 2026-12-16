<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiCompatible\ChatCompletionsAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `lighton` of the library's docs/design/adapters.md, section 9, row 11: the chat completions of LightOn's
 * Paradigm, at LightOn's address or at the address of the customer's own instance, which has the same paths.
 *
 * Every value comes from the library's docs/providers/lighton.md (read on 2026-11-27) and the library's design.
 *
 * Copied one to one from tests/Presets/LightOn.php of organiseyou/llm-gateway 0.1.0, where the library proves it (the
 * library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds, whatYouNeed()
 * and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to the library's
 * copy, so a change of a fact is made in the library first.
 */
final readonly class LightOn implements Definition
{
    /**
     * The options of row 11: the field `max_tokens`; no tool calls, because the reference documents only the older
     * `functions` form; a structured answer asked for in the system text, because the guide's `guided_json` is not
     * sent; a stream that is not asked for its usage; and the instance's model list, whose id is `technical_name`.
     */
    public const array OPTIONS = [
        'max_tokens_field' => 'max_tokens',
        'tool_calling' => 'none',
        'structured_output' => 'emulated',
        'stream_usage' => 'unasked',
        'models_path' => '/instance/models',
        'model_id_field' => 'technical_name',
    ];

    public static function preset(): Preset
    {
        return new Preset(
            id: 'lighton',
            label: 'LightOn (Paradigm)',
            description: 'LightOn\'s Paradigm at LightOn\'s address, or at the address of your own instance with the same path ending in /api/v3; you need an API key, made in Paradigm from your profile menu under "API Keys" or by an administrator in the admin panel, and the model\'s technical name as your instance lists it; tool calls are not offered, because the provider documents only an older form of them, and a model your instance marks "External" is served by another provider.',
            adapter: ChatCompletionsAdapter::class,
            baseUrlRule: BaseUrlRule::CustomerMay,
            defaultBaseUrl: 'https://paradigm.lighton.ai/api/v3',
            credentialKinds: [CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'Where LightOn runs Paradigm, its infrastructure is "hosted within the European Union", without naming the cloud provider or the country of the inference nodes, and LightOn\'s privacy policy adds that data "may be transferred to third parties operating outside the European Union"; in a hybrid set-up your data is stored with you and the computation runs on GPU nodes under LightOn\'s control; on an instance of your own, on your own infrastructure; a model of deployment type "External" on an instance is served by that other provider (condensed reading).',
            dataLocationSource: 'https://docs.lighton.ai/en/support-legal/legal-and-compliance/terms-of-use.md',
            sendsNoStoreOption: false,
            adapterOptions: self::OPTIONS,
            storageNote: 'No request option against storing: by LightOn\'s terms of use, inference run by LightOn is stateless, and input "is not stored persistently on the servers or compute nodes" beyond the time needed to answer; LightOn\'s privacy policy adds that technical logs, which exclude prompts and completions, are kept up to 90 days, and that LightOn "does not use the input and output data (prompts and completions)" for training unless you ask in writing; on an instance of your own, storage is your configuration (condensed reading).',
            storageNoteSource: 'https://docs.lighton.ai/en/support-legal/legal-and-compliance/terms-of-use.md',
        );
    }

    public static function whatYouNeed(): string
    {
        return 'An API key, made in Paradigm from your profile menu under "API Keys" or by an administrator in the admin panel. The address is LightOn\'s, or that of your own instance with the same path ending in /api/v3. The model: its technical name as your instance lists it.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
