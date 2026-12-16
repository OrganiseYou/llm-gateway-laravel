<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue;

/**
 * The names of the providers, their vendors and their products, each with how Architecture\ProviderLeaks looks for
 * it. Catalogue data: copied from the function providerNames() in tests/Architecture/ProviderNamesTest.php of
 * organiseyou/llm-gateway 0.1.0, where the reasons for each way of looking are written; tests/Catalogue holds the two
 * lists equal.
 *
 * - anywhere: the letters in any case, also inside a longer name.
 * - word: the name as a word or as a hump of a name (`Cohere`, `CohereAdapter`, `$cohere_key`), not inside a word.
 * - phrase: two words, written together or with a space, `_`, `-` or `.` between them.
 * - ordinary: a name that is also a plain word: as a word in code and strings, only capitalised in a comment.
 */
final readonly class ProviderNames
{
    /** @var array<string, array{string, list<string>}> */
    public const array ALL = [
        'OpenAI Platform (ChatGPT)' => ['anywhere', ['chatgpt']],
        'OpenAI Platform, the vendor' => ['phrase', ['open ai']],
        'OpenAI Platform, its model family' => ['word', ['gpt']],
        'Claude (Anthropic), the vendor' => ['anywhere', ['anthropic']],
        'Claude (Anthropic)' => ['word', ['claude']],
        'Gemini (Google Cloud / Vertex AI)' => ['anywhere', ['gemini', 'google', 'vertexai']],
        'Gemini, the cloud product' => ['word', ['vertex']],
        'Microsoft Copilot / Azure OpenAI' => ['anywhere', ['microsoft', 'copilot', 'azure']],
        'Microsoft, its identity service' => ['word', ['entra']],
        'Cohere' => ['word', ['cohere']],
        'Aleph Alpha (PhariaAI)' => ['phrase', ['aleph alpha']],
        'Aleph Alpha, its product' => ['anywhere', ['pharia']],
        'Silo AI (AMD)' => ['phrase', ['silo ai']],
        'Silo AI, its text models' => ['word', ['poro']],
        'Silo AI, a text model that is also a plain word' => ['ordinary', ['viking']],
        'Silo AI, the vendor' => ['word', ['amd']],
        'LightOn (Paradigm)' => ['word', ['LightOn', 'lightOn', 'light_on', 'light-on']],
        'LightOn, its product' => ['ordinary', ['paradigm']],
        'Pleias' => ['anywhere', ['pleias']],
        'Mistral' => ['anywhere', ['mistral']],
        'Kyutai' => ['anywhere', ['kyutai']],
        'Kyutai, its text model, also a plain word' => ['ordinary', ['helium']],
        'STACKIT' => ['anywhere', ['stackit']],
        'Grok' => ['word', ['grok']],
        'Grok, the vendor' => ['phrase', ['x ai']],
        'Kimi' => ['word', ['kimi']],
        'Kimi, the vendor' => ['anywhere', ['moonshot']],
        'LM Studio' => ['phrase', ['lm studio']],
    ];

    /**
     * Words of a provider's wire format: the address of a format, and fields that only a format's JSON has. A
     * neutral request never needs them. Catalogue data, chosen from the library's docs/design/adapters.md (the paths
     * of the five formats, and fields of the chat-completions format that its section 2 names).
     */
    public const array WIRE_WORDS = [
        'chat/completions',
        'v1/messages',
        'v2/chat',
        'generateContent',
        'streamGenerateContent',
        'tool_choice',
        'parallel_tool_calls',
        'response_format',
        'max_completion_tokens',
        'json_schema',
    ];
}
