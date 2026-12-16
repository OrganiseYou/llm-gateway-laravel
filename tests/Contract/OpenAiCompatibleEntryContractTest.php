<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Tests\Contract;

use OrganiseYou\LlmGateway\Contract\Credentials\BearerKey;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\Testing\AdapterSubject;
use OrganiseYou\LlmGateway\Testing\ContractSubject;
use OrganiseYou\LlmGateway\Testing\ContractTestCase;
use OrganiseYou\LlmGateway\Tests\Support\ChatCompletionsFixtures;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\OpenAiCompatible;

/**
 * The library's shared test set on a gateway built from the catalogue entry, with the subject of the library's own
 * tests/Contract/OpenAiCompatiblePresetContractTest.php: the same fixtures, model, credentials and settings.
 */
final class OpenAiCompatibleEntryContractTest extends ContractTestCase
{
    protected function subject(RetryPolicy $retry): ContractSubject
    {
        return new AdapterSubject(
            OpenAiCompatible::preset(),
            new BearerKey(self::MARKER_KEY),
            new ChatCompletionsFixtures(ChatCompletionsFixtures::PLAIN),
            'example-chat-1',
            $retry,
            baseUrl: 'https://llm.customer.example.test/v1',
        );
    }
}
