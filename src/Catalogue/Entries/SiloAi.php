<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiCompatible\ChatCompletionsAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `silo-ai` of the library's docs/design/adapters.md, section 9, row 10: Silo AI (AMD), which offers no
 * hosted chat API (decision G9, design section 7). The customer runs one of its open models on its own server that
 * speaks the chat-completions format and gives that server's address; the key is optional, since such a server may have
 * none.
 *
 * Every value comes from the library's docs/providers/silo-ai.md (read on 2026-11-27) and the library's design.
 *
 * Copied one to one from tests/Presets/SiloAi.php of organiseyou/llm-gateway 0.1.0, where the library proves it (the
 * library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds, whatYouNeed()
 * and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to the library's
 * copy, so a change of a fact is made in the library first.
 */
final readonly class SiloAi implements Definition
{
    /**
     * The options of row 10: the field `max_tokens`, no forced tool call and no parallel calls (the chat template
     * of Poro 2 refuses more than one call), and structured output and streaming emulated until a server says
     * otherwise, with a stream that is not asked for its usage.
     */
    public const array OPTIONS = [
        'max_tokens_field' => 'max_tokens',
        'named_tool_choice' => 'unsupported',
        'parallel_tool_calls' => 'none',
        'structured_output' => 'emulated',
        'streaming' => 'emulated',
        'stream_usage' => 'unasked',
    ];

    public static function preset(): Preset
    {
        return new Preset(
            id: 'silo-ai',
            label: 'Silo AI (AMD)',
            description: 'You need one of Silo AI\'s open models running on your own server that speaks the OpenAI chat-completions format, for example vLLM, at an address you give and with the key you set on that server, if it asks for one, because Silo AI and AMD offer no hosted chat API; suggested models are LumiOpen/Llama-Poro-2-8B-Instruct, LumiOpen/Llama-Poro-2-70B-Instruct, LumiOpen/Llama-Poro-2-8B-Long-Instruct and LumiOpen/Poro-34B-chat, while Viking is published as base models only and is not a chat model.',
            adapter: ChatCompletionsAdapter::class,
            baseUrlRule: BaseUrlRule::CustomerMust,
            defaultBaseUrl: null,
            credentialKinds: [CredentialKind::None, CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'Wherever you run the model: no request goes to Silo AI or AMD, neither states a processing location for chat requests, and each model\'s page says "This model isn\'t deployed by any Inference Provider."',
            dataLocationSource: 'https://huggingface.co/LumiOpen/Llama-Poro-2-8B-Instruct',
            sendsNoStoreOption: false,
            adapterOptions: self::OPTIONS,
            storageNote: 'No request option against storing, and none is needed: no request reaches Silo AI or AMD, and storing and logging are settings of your own server.',
            storageNoteSource: null,
        );
    }

    public static function whatYouNeed(): string
    {
        return 'The address of your own server that speaks the OpenAI chat-completions format, for example vLLM, running one of Silo AI\'s open models; the key you set on that server, only if it asks for one. The model: the name your server serves, for example LumiOpen/Llama-Poro-2-8B-Instruct.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
