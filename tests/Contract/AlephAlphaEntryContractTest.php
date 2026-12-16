<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Tests\Contract;

use OrganiseYou\LlmGateway\Contract\Credentials\BearerKey;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\Testing\AdapterSubject;
use OrganiseYou\LlmGateway\Testing\ContractSubject;
use OrganiseYou\LlmGateway\Testing\ContractTestCase;
use OrganiseYou\LlmGateway\Tests\Support\ChatCompletionsFixtures;
use OrganiseYou\LlmGateway\Tests\Support\FixturesWithout;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\AlephAlpha;

/**
 * The library's shared test set on a gateway built from the catalogue entry, with the subject of the library's own
 * tests/Contract/AlephAlphaPresetContractTest.php: the same fixtures, model, credentials and settings.
 */
final class AlephAlphaEntryContractTest extends ContractTestCase
{
    protected function subject(RetryPolicy $retry): ContractSubject
    {
        return new AdapterSubject(
            AlephAlpha::preset(),
            new BearerKey(self::MARKER_KEY),
            new FixturesWithout(new ChatCompletionsFixtures(ChatCompletionsFixtures::PLAIN), [
                'refused' => 'the provider\'s reference documents no field for a refusal of the model',
                'withheld' => 'on this server the finish reason content_filter means a reason the API did not understand, not withheld output',
            ]),
            'example-chat-model',
            $retry,
            baseUrl: 'https://inference.customer.example.test/v1',
        );
    }
}
