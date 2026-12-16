<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue;

use InvalidArgumentException;
use OrganiseYou\LlmGateway\Preset\Preset;

/**
 * One entry as the catalogue gives it: the preset, with the adapter options of the config laid over it, and the two
 * texts of its definition.
 */
final readonly class Entry
{
    /**
     * @param class-string<Definition> $definition
     */
    public function __construct(
        public Preset $preset,
        public string $whatYouNeed,
        public string $factsRead,
        public string $definition,
    ) {
        if (trim($whatYouNeed) === '') {
            throw new InvalidArgumentException('The entry ' . $preset->id . ' says nothing of what the customer needs.');
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $factsRead);
        if ($date === false || $date->format('Y-m-d') !== $factsRead) {
            throw new InvalidArgumentException('The date the facts of the entry ' . $preset->id . ' were read is not a date as YYYY-MM-DD.');
        }
    }

    public function id(): string
    {
        return $this->preset->id;
    }
}
