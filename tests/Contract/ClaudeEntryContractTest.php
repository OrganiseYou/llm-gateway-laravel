<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Tests\Contract;

use OrganiseYou\LlmGateway\Contract\Credentials\HeaderKey;
use OrganiseYou\LlmGateway\Contract\RetryPolicy;
use OrganiseYou\LlmGateway\Testing\AdapterSubject;
use OrganiseYou\LlmGateway\Testing\ContractSubject;
use OrganiseYou\LlmGateway\Testing\ContractTestCase;
use OrganiseYou\LlmGateway\Tests\Support\MessagesFixtures;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Claude;

/**
 * The library's shared test set on a gateway built from the catalogue entry, with the subject of the library's own
 * tests/Contract/ClaudePresetContractTest.php: the same fixtures, model, credentials and settings.
 */
final class ClaudeEntryContractTest extends ContractTestCase
{
    protected function subject(RetryPolicy $retry): ContractSubject
    {
        return new AdapterSubject(
            Claude::preset(),
            new HeaderKey(self::MARKER_KEY),
            new MessagesFixtures(),
            'example-messages-1',
            $retry,
            ['workspace_id' => 'wrkspc_example01'],
        );
    }
}
