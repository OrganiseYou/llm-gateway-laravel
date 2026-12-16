<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Tests\Contract;

use OrganiseYou\LlmGateway\Contract\Credentials\BearerKey;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\Testing\AdapterSubject;
use OrganiseYou\LlmGateway\Testing\ContractSubject;
use OrganiseYou\LlmGateway\Testing\ContractTestCase;
use OrganiseYou\LlmGateway\Tests\Support\Responses;
use OrganiseYou\LlmGateway\Tests\Support\ResponsesFixtures;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\OpenAi;

/**
 * The library's shared test set on a gateway built from the catalogue entry, with the subject of the library's own
 * tests/Contract/OpenAiPresetContractTest.php: the same fixtures, model, credentials and settings.
 */
final class OpenAiEntryContractTest extends ContractTestCase
{
    protected function subject(RetryPolicy $retry): ContractSubject
    {
        return new AdapterSubject(
            OpenAi::preset(),
            new BearerKey(self::MARKER_KEY),
            new ResponsesFixtures(ResponsesFixtures::PIECES),
            Responses::MODEL,
            $retry,
            Responses::HEADER_SETTINGS,
        );
    }

    /**
     * Every answer with a tool call carries the output list back (docs/design/adapters.md, 4.4.4).
     */
    protected function keepsDataWithEveryToolCall(): bool
    {
        return true;
    }
}
