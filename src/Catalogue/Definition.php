<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue;

use OrganiseYou\LlmGateway\Preset\Preset;

/**
 * One entry of the catalogue: a class with static methods and no state. The shipped entries are under
 * Catalogue\Entries; an application adds its own by naming its class in the config key `custom_entries`.
 */
interface Definition
{
    /**
     * The preset of this entry, built anew on every call.
     */
    public static function preset(): Preset;

    /**
     * What the customer needs from the provider to connect, in plain words: which key, which address, which model
     * name. Shown next to the settings form.
     */
    public static function whatYouNeed(): string;

    /**
     * The date, as YYYY-MM-DD, on which the facts of this entry were last read from the provider's documentation.
     */
    public static function factsRead(): string;
}
