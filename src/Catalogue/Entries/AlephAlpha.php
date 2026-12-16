<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiCompatible\ChatCompletionsAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `aleph-alpha` of the library's docs/design/adapters.md, section 9, row 9: the inference API of a PhariaAI
 * installation. PhariaAI is installed and run by the customer, so the customer must give the address (section 7); it is
 * used exactly as given, with or without `/v1`, because the provider's pages show both.
 *
 * Every value comes from the library's docs/providers/aleph-alpha.md (read on 2026-11-27) and the design.
 *
 * Copied one to one from tests/Presets/AlephAlpha.php of organiseyou/llm-gateway 0.1.0, where the library proves it
 * (the library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds,
 * whatYouNeed() and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to
 * the library's copy, so a change of a fact is made in the library first.
 */
final readonly class AlephAlpha implements Definition
{
    /**
     * The options of row 9: the field `max_tokens`; one system message, so several are joined; a `content` on an
     * assistant message that holds only tool calls; `content_filter` as "the reason was not understood"; no claim of
     * several calls in one answer; and the provider's own model list, `/model-settings`, whose id is `name`.
     */
    public const array OPTIONS = [
        'max_tokens_field' => 'max_tokens',
        'system_messages' => 'joined',
        'assistant_content_without_text' => 'empty_string',
        'finish_content_filter' => 'unknown',
        'parallel_tool_calls' => 'none',
        'models_path' => '/model-settings',
        'model_id_field' => 'name',
    ];

    public static function preset(): Preset
    {
        return new Preset(
            id: 'aleph-alpha',
            label: 'Aleph Alpha (PhariaAI)',
            description: 'PhariaAI runs on your own cluster: give the address of its inference API exactly as your administrator gave it, with or without /v1, and a bearer token, which an administrator makes for a service account in PhariaOS or you copy from your profile in PhariaStudio; a hosted access exists by invitation only, at an address sent to you by mail, and its keys end after 30 days; any model your administrator enabled for chat works, and an administrator can set a model to forward its requests to another provider.',
            adapter: ChatCompletionsAdapter::class,
            baseUrlRule: BaseUrlRule::CustomerMust,
            defaultBaseUrl: null,
            credentialKinds: [CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'In your own installation, on your premises or in your own cloud, as you choose: "We do not currently provide a SaaS offering for PhariaAI."; an administrator can configure a model to forward its requests to another provider\'s API, which the API does not show; for the hosted access by invitation the location is not stated by the provider.',
            dataLocationSource: 'https://docs.aleph-alpha.com/phariaai-install-config-guide/latest/installation/before-you-start/deployment-options.html',
            sendsNoStoreOption: false,
            adapterOptions: self::OPTIONS,
            storageNote: 'No request option against storing, and none to send: the chat endpoint has no such field and no page says it stores chat requests; PhariaAI is "a self-hosted product", and logging, monitoring and backups are yours in the provider\'s shared-responsibility table; whether the provider trains on requests is not addressed on the pages read.',
            storageNoteSource: 'https://docs.aleph-alpha.com/phariaai-install-config-guide/latest/installation/before-you-start/shared-responsibility-model.html',
        );
    }

    public static function whatYouNeed(): string
    {
        return 'The address of your PhariaAI inference API, exactly as your administrator gave it, with or without /v1 (the hosted access, by invitation only, has an address sent to you by mail). A bearer token, made by an administrator for a service account in PhariaOS or copied from your profile in PhariaStudio; keys of the hosted access end after 30 days. The model: any model your administrator enabled for chat.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
