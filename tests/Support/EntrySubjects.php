<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Tests\Support;

use OrganiseYou\LlmGateway\Contract\Credentials\BearerKey;
use OrganiseYou\LlmGateway\Contract\Credentials\BearerToken;
use OrganiseYou\LlmGateway\Contract\Credentials\Credentials;
use OrganiseYou\LlmGateway\Contract\Credentials\HeaderKey;
use OrganiseYou\LlmGateway\Testing\AdapterFixtures;
use OrganiseYou\LlmGateway\Tests\Support\ChatCompletionsFixtures;
use OrganiseYou\LlmGateway\Tests\Support\ChatV2;
use OrganiseYou\LlmGateway\Tests\Support\ChatV2Fixtures;
use OrganiseYou\LlmGateway\Tests\Support\FixedTokenSupplier;
use OrganiseYou\LlmGateway\Tests\Support\GenerateContent;
use OrganiseYou\LlmGateway\Tests\Support\GenerateContentFixtures;
use OrganiseYou\LlmGateway\Tests\Support\MessagesFixtures;
use OrganiseYou\LlmGateway\Tests\Support\Responses;
use OrganiseYou\LlmGateway\Tests\Support\ResponsesFixtures;

/**
 * For every shipped entry, what a test needs to build a gateway from it and get an answer: the library's own
 * fixtures of its format, a model, credentials of the kind it takes, and its settings and base URL. The same subjects
 * as the library's tests/Contract/*PresetContractTest.php. The key is made up.
 */
final class EntrySubjects
{
    public const string KEY = 'test-key-not-a-real-one';

    /**
     * @return array<string, array{fixtures: AdapterFixtures, model: string, credentials: Credentials, settings: array<string, string>, baseUrl: ?string}>
     */
    public static function all(): array
    {
        $bearer = new BearerKey(self::KEY);

        return [
            'openai' => self::subject(new ResponsesFixtures(ResponsesFixtures::PIECES), Responses::MODEL, $bearer, Responses::HEADER_SETTINGS),
            'openai-eu' => self::subject(new ResponsesFixtures(ResponsesFixtures::PIECES), Responses::MODEL, $bearer, Responses::HEADER_SETTINGS),
            'claude' => self::subject(new MessagesFixtures(), 'example-messages-1', new HeaderKey(self::KEY), ['workspace_id' => 'wrkspc_example01']),
            'gemini' => self::subject(new GenerateContentFixtures(GenerateContentFixtures::KEY_IN_A_HEADER), GenerateContent::MODEL, new HeaderKey(self::KEY)),
            'vertex-ai' => self::subject(new GenerateContentFixtures(GenerateContentFixtures::TOKEN), GenerateContent::MODEL, new BearerToken(new FixedTokenSupplier(self::KEY)), ['project' => 'example-project', 'location' => 'europe-west4']),
            'vertex-ai-eu' => self::subject(new GenerateContentFixtures(GenerateContentFixtures::TOKEN), GenerateContent::MODEL, new BearerToken(new FixedTokenSupplier(self::KEY)), ['project' => 'example-project']),
            'cohere' => self::subject(new ChatV2Fixtures(), ChatV2::MODEL, $bearer),
            'aleph-alpha' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::PLAIN), 'example-chat-model', $bearer, [], 'https://inference.customer.example.test/v1'),
            'silo-ai' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::PLAIN), 'LumiOpen/Llama-Poro-2-8B-Instruct', $bearer, [], 'https://inference.example.test/v1'),
            'lighton' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::STREAM_WITHOUT_USAGE), 'example-model', $bearer),
            'pleias' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::MINIMAL), 'PleIAs/baguettotron-600m', $bearer, [], 'https://inference.example.test/v1'),
            'mistral' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::CONTENT_ENTRIES), 'example-large-1', $bearer),
            'mistral-eu' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::CONTENT_ENTRIES), 'example-large-1', $bearer),
            'stackit' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::PLAIN), 'openai/gpt-oss-120b', $bearer),
            'grok' => self::subject(new ResponsesFixtures(ResponsesFixtures::WHOLE_CALLS), Responses::MODEL, $bearer),
            'kimi' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::REASONING), 'kimi-k3', $bearer),
            'kimi-cn' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::REASONING), 'kimi-k3', $bearer),
            'lm-studio' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::PLAIN), 'example-publisher/example-model-7b', $bearer),
            'openai-compatible' => self::subject(new ChatCompletionsFixtures(ChatCompletionsFixtures::PLAIN), 'example-chat-1', $bearer, [], 'https://llm.customer.example.test/v1'),
        ];
    }

    /**
     * @param array<string, string> $settings
     * @return array{fixtures: AdapterFixtures, model: string, credentials: Credentials, settings: array<string, string>, baseUrl: ?string}
     */
    private static function subject(AdapterFixtures $fixtures, string $model, Credentials $credentials, array $settings = [], ?string $baseUrl = null): array
    {
        return ['fixtures' => $fixtures, 'model' => $model, 'credentials' => $credentials, 'settings' => $settings, 'baseUrl' => $baseUrl];
    }
}
