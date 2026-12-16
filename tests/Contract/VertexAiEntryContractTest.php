<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Tests\Contract;

use OrganiseYou\LlmGateway\Contract\Credentials\BearerToken;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\Testing\AdapterSubject;
use OrganiseYou\LlmGateway\Testing\ContractSubject;
use OrganiseYou\LlmGateway\Testing\ContractTestCase;
use OrganiseYou\LlmGateway\Tests\Support\FixedTokenSupplier;
use OrganiseYou\LlmGateway\Tests\Support\GenerateContent;
use OrganiseYou\LlmGateway\Tests\Support\GenerateContentFixtures;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\VertexAi;

/**
 * The library's shared test set on a gateway built from the catalogue entry, with the subject of the library's own
 * tests/Contract/VertexAiPresetContractTest.php: the same fixtures, model, credentials and settings.
 */
final class VertexAiEntryContractTest extends ContractTestCase
{
    protected function subject(RetryPolicy $retry): ContractSubject
    {
        return new AdapterSubject(
            VertexAi::preset(),
            new BearerToken(new FixedTokenSupplier(self::MARKER_KEY)),
            new GenerateContentFixtures(GenerateContentFixtures::TOKEN),
            GenerateContent::MODEL,
            $retry,
            ['project' => 'example-project', 'location' => 'europe-west4'],
        );
    }

    /**
     * The format gives a tool call an id or none, and the neutral call cannot say which: the parts of every answer
     * with a tool call travel in its opaque part.
     */
    protected function keepsDataWithEveryToolCall(): bool
    {
        return true;
    }
}
