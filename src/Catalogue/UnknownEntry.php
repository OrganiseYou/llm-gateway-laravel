<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue;

use OutOfBoundsException;

/**
 * No entry with this id is in the catalogue, or it is switched off. Never answered with another entry.
 */
final class UnknownEntry extends OutOfBoundsException
{
    public function __construct(public readonly string $entryId)
    {
        // The id is a word of the application's config, never a secret; it is named only when it looks like an id.
        parent::__construct(preg_match('/^[a-z][a-z0-9-]{0,63}$/D', $entryId) === 1
            ? 'The catalogue has no entry ' . $entryId . ' that is switched on.'
            : 'The catalogue has no entry with this id.');
    }
}
