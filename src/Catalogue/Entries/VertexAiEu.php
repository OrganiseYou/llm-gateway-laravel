<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\Gemini\GenerateContentAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGateway\Preset\PresetField;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `vertex-ai-eu` of the library's docs/design/adapters.md, section 9, row 6: Gemini through Google Cloud
 * (Vertex AI) at the endpoint of the EU multi-region. A second entry and not a setting of `vertex-ai`, because one
 * address cannot state its data location truthfully (decision G73), and a setting must never choose the host (G43). Its
 * address is fixed: only the project is filled in, and the location is `eu`. It carries the publisher path, so a model
 * name is a bare id (decision G113).
 *
 * Every value comes from the library's docs/providers/gemini.md (read on 2026-11-27) and the library's design.
 *
 * Copied one to one from tests/Presets/VertexAiEu.php of organiseyou/llm-gateway 0.1.0, where the library proves it
 * (the library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds,
 * whatYouNeed() and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to
 * the library's copy, so a change of a fact is made in the library first.
 */
final readonly class VertexAiEu implements Definition
{
    /** The options of row 6: those of row 5. */
    public const array OPTIONS = [
        'model_listing' => 'none',
        'tools_with_structured_output' => 'emulated',
    ];

    public static function preset(): Preset
    {
        return new Preset(
            id: 'vertex-ai-eu',
            label: 'Gemini (Google Cloud / Vertex AI), EU multi-region',
            description: 'Gemini through Google Cloud at the endpoint of the EU multi-region: you need a Google Cloud project with billing and the API switched on, its project id, and an access token of a service account that may call the models (the permission aiplatform.endpoints.predict), which your application supplies and which lasts one hour by default; which Gemini models the EU multi-region serves is per model; the model is a bare id such as gemini-<version>-<tier>.',
            adapter: GenerateContentAdapter::class,
            baseUrlRule: BaseUrlRule::Fixed,
            defaultBaseUrl: 'https://aiplatform.eu.rep.googleapis.com/v1/projects/{project}/locations/eu/publishers/google',
            credentialKinds: [CredentialKind::BearerToken],
            keyHeader: null,
            fields: [
                new PresetField('project', 'Google Cloud project id', true, '[A-Za-z0-9._-]+'),
            ],
            dataLocation: 'The EU multi-region: multi-region endpoints "let you ensure that machine learning processing of Customer Data by the service stays within a specific jurisdictional boundary, such as the United States or the European Union"; by Google\'s data-residency page the eu multi-region covers EU member states and excludes the United Kingdom and Switzerland, and its table lists most Gemini models, not all, under it.',
            dataLocationSource: 'https://docs.cloud.google.com/vertex-ai/generative-ai/docs/learn/locations',
            sendsNoStoreOption: false,
            adapterOptions: self::OPTIONS,
            storageNote: 'No request option against storing: caching is on by default (in memory, at most 24 hours) and is switched off per project by a project admin; by Google\'s abuse-monitoring page, prompts may be logged when flagged, up to 90 days in the chosen region, customers with a Google Cloud Master Agreement are exempt by default, and the newest "Frontier" models log prompts and answers for up to 30 days; and "Google won\'t use your data to train or fine-tune any AI/ML models without your prior permission or instruction."',
            storageNoteSource: 'https://docs.cloud.google.com/vertex-ai/generative-ai/docs/data-governance',
        );
    }

    public static function whatYouNeed(): string
    {
        return 'A Google Cloud project with billing and the API switched on, and its project id. An access token of a service account with the permission aiplatform.endpoints.predict, which your application supplies (it lasts one hour by default). The address is fixed (the EU multi-region). The model: a bare id such as gemini-<version>-<tier>; this entry lists no models, so the name is typed.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
