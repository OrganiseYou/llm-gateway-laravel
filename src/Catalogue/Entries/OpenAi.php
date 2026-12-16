<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiResponses\ResponsesAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGateway\Preset\PresetField;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `openai` of the library's docs/design/adapters.md, section 9, row 1: the OpenAI Platform at its global
 * address, on the Responses adapter (decision G59, decided (a)).
 *
 * Every value comes from the library's docs/providers/openai.md (read on 2026-11-27, its section "The Responses format"
 * on 2026-12-16) and the library's design.
 *
 * Copied one to one from tests/Presets/OpenAi.php of organiseyou/llm-gateway 0.1.0, where the library proves it (the
 * library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds, whatYouNeed()
 * and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to the library's
 * copy, so a change of a fact is made in the library first.
 */
final readonly class OpenAi implements Definition
{
    /**
     * The options of row 1 (4.4.1): a maximum of output tokens below 16 is refused before sending, because the
     * provider documents `max_output_tokens` with a "minimum 16" (decision G174).
     */
    public const array OPTIONS = ['max_output_tokens_minimum' => 16];

    /**
     * The form of the two ids, which the library's docs/providers/openai.md does not give: one header-safe word of
     * letters, digits, `_` and `-` (decision G301).
     */
    public const string ID_PATTERN = '[A-Za-z0-9_-]{1,128}';

    /**
     * What both entries say on storage: the adapter sends `store: false` on every request, which does not end the
     * abuse-monitoring logs (the library's docs/design/adapters.md, section 11).
     */
    public const string STORAGE_NOTE = 'The request option store: false is sent on every request, so no response is kept for later retrieval; abuse-monitoring logs are still kept up to 30 days whatever store says, unless the organization or project has Zero Data Retention or Modified Abuse Monitoring, both only with OpenAI\'s approval through its sales team; "data sent to the OpenAI API is not used to train or improve OpenAI models" unless you opt in; and OpenAI\'s data-residency guide counts the schema of a structured answer as system data, not customer content.';

    public static function preset(): Preset
    {
        return new Preset(
            id: 'openai',
            label: 'OpenAI Platform (ChatGPT)',
            description: 'OpenAI\'s API at its global address, in the Responses format; you need an API key of a project in your organization on the OpenAI Platform, and the organization and project ids only when you belong to more than one organization or use a legacy user key.',
            adapter: ResponsesAdapter::class,
            baseUrlRule: BaseUrlRule::Fixed,
            defaultBaseUrl: 'https://api.openai.com/v1',
            credentialKinds: [CredentialKind::BearerKey],
            keyHeader: null,
            fields: self::fields(),
            dataLocation: 'No processing region is promised on this address: OpenAI\'s data-residency guide marks a request to the default address "No processing constraint"; processing in Europe is promised only on the Europe address, with the key of a project that allows residency in Europe.',
            dataLocationSource: 'https://developers.openai.com/api/docs/guides/data-residency',
            sendsNoStoreOption: true,
            adapterOptions: self::OPTIONS,
            storageNote: self::STORAGE_NOTE,
            storageNoteSource: 'https://developers.openai.com/api/docs/guides/your-data',
        );
    }

    /**
     * The two settings of row 1, both optional and each sent in its own header: which organization and which
     * project a request counts for. Neither header carries a credential.
     *
     * @return list<PresetField>
     */
    public static function fields(): array
    {
        return [
            new PresetField('organization', 'Organization id', false, self::ID_PATTERN, 'OpenAI-Organization'),
            new PresetField('project', 'Project id', false, self::ID_PATTERN, 'OpenAI-Project'),
        ];
    }

    public static function whatYouNeed(): string
    {
        return 'An API key of a project in your organization on the OpenAI Platform; the organization id and the project id only when you belong to more than one organization or use a legacy user key. The address is fixed. The model: a name from the model list your key gives.';
    }

    public static function factsRead(): string
    {
        return '2026-12-16';
    }
}
