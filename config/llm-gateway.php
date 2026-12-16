<?php

declare(strict_types=1);

// The configuration of organiseyou/llm-gateway-laravel. It holds no key and reads no environment variable: the
// application reads each key from its own vault and hands it to LlmGateways::make().

return [

    // The retries of one call. The number of waits is the number of retries; a provider that asks for a longer
    // wait than max_provider_wait fails at once, telling the wait. A make() call can give its own policy.
    'retry' => [
        'waits' => [1.0, 2.0, 4.0],
        'max_provider_wait' => 30.0,
    ],

    'timeouts' => [
        // The time of one call, all attempts and waits included, for the requests this package makes itself (the
        // connection check) and for the application to use in its own requests (BridgeConfig::$callTimeoutSeconds).
        'call' => 120.0,
    ],

    'transport' => [
        // The longest time to make a connection.
        'connect_timeout_seconds' => 10.0,

        // The longest time of one attempt, below the time left of the call; null for none. An attempt that runs
        // into it while the call had time left counts as a lost connection, which the library tries again.
        'attempt_timeout_seconds' => null,

        // Whether a stream hands out the body as it arrives (Guzzle's PHP stream handler, which needs
        // allow_url_fopen), or reads it whole first (cURL). An outbound rule that pins the address it checked
        // through cURL needs false.
        'stream_bodies' => true,

        // Without a bound OutboundRule no gateway is built. Set false only where no request can leave, such as
        // the tests of this package.
        'require_outbound_rule' => true,
    ],

    // The shipped entries, in the order of the library's design. An entry is on when enabled is true; an id that is
    // not listed here is off. options are adapter options laid over the entry's own (Preset::withAdapterOptions()),
    // for what you learned about a provider that the entry does not say, such as a connection check that found a
    // capability.
    'entries' => [
        'openai' => ['enabled' => true, 'options' => []],
        'openai-eu' => ['enabled' => true, 'options' => []],
        'claude' => ['enabled' => true, 'options' => []],
        'gemini' => ['enabled' => true, 'options' => []],
        'vertex-ai' => ['enabled' => true, 'options' => []],
        'vertex-ai-eu' => ['enabled' => true, 'options' => []],
        'cohere' => ['enabled' => true, 'options' => []],
        'aleph-alpha' => ['enabled' => true, 'options' => []],
        'silo-ai' => ['enabled' => true, 'options' => []],
        'lighton' => ['enabled' => true, 'options' => []],
        'pleias' => ['enabled' => true, 'options' => []],
        'mistral' => ['enabled' => true, 'options' => []],
        'mistral-eu' => ['enabled' => true, 'options' => []],
        'stackit' => ['enabled' => true, 'options' => []],
        'grok' => ['enabled' => true, 'options' => []],
        'kimi' => ['enabled' => true, 'options' => []],
        'kimi-cn' => ['enabled' => true, 'options' => []],
        'lm-studio' => ['enabled' => true, 'options' => []],
        'openai-compatible' => ['enabled' => true, 'options' => []],
    ],

    // Your own entries: classes that implement OrganiseYou\LlmGatewayLaravel\Catalogue\Definition. Each is on.
    'custom_entries' => [],

];
