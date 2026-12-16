<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\Gemini\GenerateContentAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `gemini` of the library's docs/design/adapters.md, section 9, row 4: Google's Gemini API (the "Gemini
 * Developer API"), its one global host, with an API key in a header. The two Google Cloud entries `vertex-ai` and
 * `vertex-ai-eu` use the same adapter and differ only in base URL, sign-in and options.
 *
 * Every value comes from the library's docs/providers/gemini.md (read on 2026-11-27) and the library's design.
 *
 * Copied one to one from tests/Presets/Gemini.php of organiseyou/llm-gateway 0.1.0, where the library proves it (the
 * library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds, whatYouNeed()
 * and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to the library's
 * copy, so a change of a fact is made in the library first.
 */
final readonly class Gemini implements Definition
{
    /**
     * The option of row 4: every request carries `store: false`, which the provider says takes precedence over the
     * project's setting of developer logs. The field for a structured answer is the adapter's default
     * (`response_json_schema`), which is not confirmed (design 4.2).
     */
    public const array OPTIONS = [
        'store_field' => 'false',
    ];

    public static function preset(): Preset
    {
        return new Preset(
            id: 'gemini',
            label: 'Gemini (Gemini API)',
            description: 'Google\'s Gemini API at its one global address, with no region to choose: you need an API key from the API-keys page of Google AI Studio, whose project is a Google Cloud project underneath and must be on paid billing for use with people in the EEA, Switzerland or the UK; the model is a bare id such as gemini-<version>-<tier>.',
            adapter: GenerateContentAdapter::class,
            baseUrlRule: BaseUrlRule::Fixed,
            defaultBaseUrl: 'https://generativelanguage.googleapis.com/v1beta',
            credentialKinds: [CredentialKind::HeaderKey],
            keyHeader: 'x-goog-api-key',
            fields: [],
            dataLocation: 'No region can be chosen and none is promised: Google\'s terms say "This data may be stored transiently or cached in any country in which Google or its agents maintain facilities."',
            dataLocationSource: 'https://aistudio.google.com/docs/terms.md',
            sendsNoStoreOption: true,
            adapterOptions: self::OPTIONS,
            storageNote: 'Every request sends store: false, which "takes precedence over the project-level" setting of developer logs, which are on by default for projects created on or after 2026-10-26 and kept up to 55 days; it does not cover abuse monitoring, which keeps prompts and outputs for 55 days by Google\'s usage-policies page and "a limited period" by the Gemini API terms, with no opt-out described; by those terms prompts are not used for training on paid use but are on the unpaid tier, with human review, while for users in the EEA, Switzerland and the UK the paid terms apply to all use; for guaranteed zero retention Google points to Google Cloud.',
            storageNoteSource: 'https://aistudio.google.com/docs/logs-policy.md',
        );
    }

    public static function whatYouNeed(): string
    {
        return 'An API key from the API-keys page of Google AI Studio; its project must be on paid billing for use with people in the EEA, Switzerland or the UK. The address is fixed. The model: a bare id such as gemini-<version>-<tier>, from the model list your key gives.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
