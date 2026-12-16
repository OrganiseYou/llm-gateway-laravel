<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiCompatible\ChatCompletionsAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `lm-studio` of the library's docs/design/adapters.md, section 9, row 20: the local server of LM Studio on
 * the customer's own machine. The address is suggested and the customer may replace it (another port, another machine);
 * no key is needed until the customer switches authentication on.
 *
 * Every value comes from the library's docs/providers/lm-studio.md (read on 2026-11-27) and the design.
 *
 * Copied one to one from tests/Presets/LmStudio.php of organiseyou/llm-gateway 0.1.0, where the library proves it (the
 * library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds, whatYouNeed()
 * and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to the library's
 * copy, so a change of a fact is made in the library first.
 */
final readonly class LmStudio implements Definition
{
    /**
     * The options of row 20: the field `max_tokens`, and no named tool forced, which the provider does not document.
     */
    public const array OPTIONS = [
        'max_tokens_field' => 'max_tokens',
        'named_tool_choice' => 'unsupported',
    ];

    public static function preset(): Preset
    {
        return new Preset(
            id: 'lm-studio',
            label: 'LM Studio',
            description: 'LM Studio on your own machine: start its local server (the "Start server" switch in the Developer tab, or lms server start) and give its address, by default http://localhost:1234/v1; any chat model you downloaded in it works, and the first request to a model that is not loaded takes longer; no key is needed unless you switched on "Require Authentication" in the server settings, and then you give a token made there under "Manage Tokens".',
            adapter: ChatCompletionsAdapter::class,
            baseUrlRule: BaseUrlRule::CustomerMay,
            defaultBaseUrl: 'http://localhost:1234/v1',
            credentialKinds: [CredentialKind::None, CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'On your own machine: the provider says that requests to the local server "stay local" and that "Nothing you enter into LM Studio when chatting with LLMs leaves your device."; with LM Link the model may run on another device of yours, and whether that traffic passes the provider\'s servers is not stated (condensed reading).',
            dataLocationSource: 'https://lmstudio.ai/docs/app/offline',
            sendsNoStoreOption: false,
            adapterOptions: self::OPTIONS,
            storageNote: 'Nothing to send: the chat-completions endpoint keeps no conversation; the local log (lms log stream) shows the text sent to the model and its output to anyone with access to your machine, and how long the application keeps logs is not stated; the application\'s privacy policy does not speak of training for local use.',
            storageNoteSource: 'https://lmstudio.ai/docs/developer/rest',
        );
    }

    public static function whatYouNeed(): string
    {
        return 'The address of LM Studio\'s local server, by default http://localhost:1234/v1: start it with the "Start server" switch in the Developer tab, or lms server start. No key, unless you switched on "Require Authentication" in the server settings; then a token made there under "Manage Tokens". The model: any chat model you downloaded in LM Studio.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
