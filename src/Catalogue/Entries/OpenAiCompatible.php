<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiCompatible\ChatCompletionsAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `openai-compatible` of the library's docs/design/adapters.md, section 9, row 21: "other, OpenAI-compatible"
 * (decision G15, LR-21): a base URL, an optional key and a model name, for any server of the chat-completions format.
 * Nothing of that server is documented, so every capability that could fail reports the value that cannot (G70).
 *
 * Its values come from the library's design (sections 7, 9 and 11); there is no provider file.
 *
 * Copied one to one from tests/Presets/OpenAiCompatible.php of organiseyou/llm-gateway 0.1.0, where the library proves
 * it (the library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds,
 * whatYouNeed() and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to
 * the library's copy, so a change of a fact is made in the library first.
 */
final readonly class OpenAiCompatible implements Definition
{
    /**
     * The options of row 21: the field `max_tokens` (not confirmed for any server, design section 9, note 3); no
     * named tool forced; no claim of several calls in one answer; a structured answer asked for in the system text;
     * a stream given as one whole answer; and a stream that is not asked for its usage.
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
            id: 'openai-compatible',
            label: 'Other, OpenAI-compatible',
            description: 'Any server you choose that speaks the OpenAI chat-completions format, for example one you run yourself with a model of your choice: give its address, a key if the server asks for one, and the name of the model it serves; until a check shows the server can do more, a structured answer is asked for in the system text and a stream arrives as one whole answer.',
            adapter: ChatCompletionsAdapter::class,
            baseUrlRule: BaseUrlRule::CustomerMust,
            defaultBaseUrl: null,
            credentialKinds: [CredentialKind::None, CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'Wherever the address you gave points to: no provider states it, because the server is your choice; an address you give may be a third party\'s service, which then receives what you send.',
            dataLocationSource: null,
            sendsNoStoreOption: false,
            adapterOptions: self::OPTIONS,
            storageNote: 'Nothing to send: no request option against storing is sent, and storing and logging are settings of the server you chose.',
            storageNoteSource: null,
        );
    }

    public static function whatYouNeed(): string
    {
        return 'The address of a server you choose that speaks the OpenAI chat-completions format; a key only if that server asks for one. The model: the name of the model that server serves.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
