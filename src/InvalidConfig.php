<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel;

use InvalidArgumentException;

/**
 * A value of config/llm-gateway.php breaks its rule. The message names the key, never a value.
 */
final class InvalidConfig extends InvalidArgumentException {}
