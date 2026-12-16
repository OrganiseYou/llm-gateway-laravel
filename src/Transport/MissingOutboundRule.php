<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Transport;

use LogicException;

/**
 * No outbound rule is bound, and the config asks for one: no gateway is built.
 */
final class MissingOutboundRule extends LogicException
{
    public function __construct()
    {
        parent::__construct(
            'No gateway is built without an outbound rule: bind an implementation of ' . OutboundRule::class
            . ' in your service provider, or set llm-gateway.transport.require_outbound_rule to false.',
        );
    }
}
