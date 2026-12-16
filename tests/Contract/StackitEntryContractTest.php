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
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Stackit;

/**
 * The library's shared test set on a gateway built from the catalogue entry, with the subject of the library's own
 * tests/Contract/StackitPresetContractTest.php: the same fixtures, model, credentials and settings.
 */
final class StackitEntryContractTest extends ContractTestCase
{
    protected function subject(RetryPolicy $retry): ContractSubject
    {
        return new AdapterSubject(
            Stackit::preset(),
            new BearerKey(self::MARKER_KEY),
            new FixturesWithout(new ChatCompletionsFixtures(ChatCompletionsFixtures::PLAIN), [
                'refused' => 'the provider documents no field for a refusal of the model',
                'withheld' => 'the provider documents no finish reason for withheld output',
            ]),
            'openai/gpt-oss-120b',
            $retry,
        );
    }
}
