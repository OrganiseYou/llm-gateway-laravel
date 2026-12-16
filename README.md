# LLM gateway for Laravel

`organiseyou/llm-gateway-laravel` is the Laravel layer on top of
[`organiseyou/llm-gateway`](https://packagist.org/packages/organiseyou/llm-gateway), the PHP library that talks to
many LLM providers through one interface. The library ships no provider presets; this package holds them, and builds
a gateway the Laravel way:

- **the catalogue**: 19 provider entries, each a copy of the library's tested definition, with a config switch per
  entry and a plain-words text of what a customer needs to connect;
- **the wiring**: one call turns an entry id, credentials from your own vault and the customer's settings into a
  `Contract\Gateway`, over Laravel's HTTP client, with your outbound rule on every request;
- **the tools**: a fake for your tests, an artisan command for the connection check, Laravel events for every HTTP
  attempt and for the tool loop, validation rules for a settings form, and an architecture scan that keeps provider
  names out of your code.

It keeps no state, has no database, reads no key from anywhere and opens no connection of its own. Which organisation
uses which provider, its key, its limits and its prompts stay in your application.

## Status

Version 0.1, on [Packagist](https://packagist.org/packages/organiseyou/llm-gateway-laravel). No version is tagged
yet, so `^0.1` resolves once `v0.1.0` is. **No entry has been run against a real provider**: every test uses Laravel's HTTP
fake, Guzzle's mock handler or the library's fake transport, with fixtures the library wrote by hand from each
provider's documentation. See [Live checks](#live-checks).

## Install

Laravel 12 and PHP 8.4. The package is on
[Packagist](https://packagist.org/packages/organiseyou/llm-gateway-laravel):

```bash
composer require organiseyou/llm-gateway-laravel:^0.1
php artisan vendor:publish --tag=llm-gateway-config
```

The service provider is discovered. Then bind your outbound rule (below): **without one no gateway is built.**

## Configuration

`config/llm-gateway.php` holds no key and reads no environment variable.

| Key | Default | What it is |
|---|---|---|
| `retry.waits` | `[1.0, 2.0, 4.0]` | The waits between retries, in seconds; their number is the number of retries. |
| `retry.max_provider_wait` | `30.0` | The longest wait accepted from a provider; one that asks for more fails at once. |
| `timeouts.call` | `120.0` | The time of one call: used by `llm-gateway:check`, and for your own requests (`BridgeConfig::$callTimeoutSeconds`). |
| `transport.connect_timeout_seconds` | `10.0` | The longest time to make a connection. |
| `transport.attempt_timeout_seconds` | `null` | The longest time of one attempt, below the time left of the call. Running into it while the call had time left counts as a lost connection, which is tried again. |
| `transport.stream_bodies` | `true` | Read a stream as it arrives (Guzzle's PHP stream handler, needs `allow_url_fopen`). Set `false` when your outbound rule pins the address through cURL: the body is then read whole before its pieces are handed out. |
| `transport.require_outbound_rule` | `true` | Refuse to build a gateway without a bound `OutboundRule`. |
| `entries.<id>.enabled` | `true` for every shipped entry | Whether the entry is on. An id not listed is off. |
| `entries.<id>.options` | `[]` | Adapter options laid over the entry's own (`Preset::withAdapterOptions()`), for what you learned about a provider, such as a capability the connection check found. |
| `custom_entries` | `[]` | Your own entries: classes that implement `Catalogue\Definition`. |

## Usage

### Your outbound rule

Every request passes the rule you bind. It is a Guzzle middleware; it sees the request with `[secret]` in place of the
sign-in header, may change the options of the attempt (pin the address it checked, for example), and refuses by
throwing `RequestRefused`. Anything else it throws passes through the gateway unchanged.

```php
use OrganiseYou\LlmGatewayLaravel\Transport\OutboundRule;
use OrganiseYou\LlmGatewayLaravel\Transport\RequestRefused;
use Psr\Http\Message\RequestInterface;

final class PublicAddressesOnly implements OutboundRule
{
    public function middleware(): callable
    {
        return fn(callable $handler): callable => function (RequestInterface $request, array $options) use ($handler) {
            if (! $this->isPublic($request->getUri()->getHost())) {
                throw new RequestRefused();   // the attempt ends as "blocked"; the call as not_configured
            }

            return $handler($request, $options);
        };
    }

    private function isPublic(string $host): bool { /* your own check */ }
}

// In a service provider of your application:
$this->app->bind(OutboundRule::class, PublicAddressesOnly::class);
```

### A gateway

The entry id comes from your config or your database, the key from your vault. Nothing is sent until you call it.

```php
use OrganiseYou\LlmGateway\Contract\Credentials\BearerKey;
use OrganiseYou\LlmGateway\Contract\Message;
use OrganiseYou\LlmGateway\Contract\Request;
use OrganiseYou\LlmGatewayLaravel\LlmGateways;

$gateway = app(LlmGateways::class)->make(
    entryId: config('ai.provider'),               // 'mistral', 'claude', … — named in config only
    credentials: new BearerKey($vault->key()),    // from your own vault
    baseUrl: null,                                // for an entry that asks for an address
    settings: [],                                 // the customer's values for the entry's fields
);

$answer = $gateway->complete(new Request(
    model: $model,
    messages: [Message::user('Say hello.')],
    timeoutSeconds: app(\OrganiseYou\LlmGatewayLaravel\BridgeConfig::class)->callTimeoutSeconds,
));
```

`$gateway` is the library's `Contract\Gateway`: `complete()`, `stream()`, `models()`, `capabilities()` and `check()`
work as the library's README describes. `make()` throws `Catalogue\UnknownEntry` for an id that is not on (never
another entry), the library's `GatewayException` (`not_configured`) when the credentials, base URL or settings do
not fit, and `Transport\MissingOutboundRule` when no rule is bound. A fifth argument, a `RetryPolicy`, replaces the
config's for this gateway. `resolveBaseUrl($entryId, $baseUrl, $settings)` gives the address every request will start
with, to check when a customer saves the settings.

### What the transport does

The transport is Laravel's HTTP client, so `Http::fake()` and `Http::preventStrayRequests()` cover it. On every
attempt it sends exactly the library's request; turns redirects off (a 3xx is the failure "redirected", nothing more
is sent); returns every other status as a response; uses no proxy and no cookies; and gives the attempt the smaller of
the call's time left and your attempt cap. The sign-in headers are added by the innermost middleware: Laravel's
`RequestSending` event, its fakes and recorder, your global middleware and your rule all see `[secret]`. A request
whose address or `Host` header something above it changed is refused. Nothing of an exception of the HTTP client is
passed on. `Http::globalOptions()` are not applied.

### Events

| Event | When | What it carries |
|---|---|---|
| `Events\AttemptStarted` | before every HTTP attempt | `$attempt`: the library's `Transport\AttemptStarted` (entry id, operation, trace id, attempt number, the request) |
| `Events\AttemptFinished` | after it, also when a stream ends | `$attempt`: the library's `Transport\AttemptFinished` (with the response, outcome, failure, retry, duration) |
| `Events\ToolLoopEvent` | each event of a `Loop\DispatchingToolLoop` | `$event`: the library's `Loop\LoopEvent` |

They are dispatched synchronously. Read a request with `$event->attempt->request->toArray()`: every secret header shows
as `[secret]`; never call `allHeaders()`, which is the transport's form. A queued listener cannot take an attempt
event, because the library's secrets refuse to be serialized: copy what you keep in a synchronous listener. A
provider can repeat a key in its response body: pass bodies through your redactor before you store them. Bind
`Redaction\RedactsSecrets` and `make()` hands it every secret of the credentials before the gateway is returned.

The library's waits between retries go through Laravel's `Sleep`, so `Sleep::fake()` sees them in your tests.

### The tool loop

```php
use OrganiseYou\LlmGateway\Loop\LoopLimits;
use OrganiseYou\LlmGatewayLaravel\Loop\DispatchingToolLoop;

$loop = new DispatchingToolLoop($gateway, app('events'));
$result = $loop->complete($request, $yourExecutor, new LoopLimits(maxRounds: 8, maxToolCalls: 16));
// or foreach ($loop->stream(...) as $event) { … }; each event is also dispatched as Events\ToolLoopEvent
```

The package runs no tool: every call goes to your `ToolExecutor`.

### In your tests

```php
use OrganiseYou\LlmGatewayLaravel\Testing\FakeLlmGateways;

$fake = FakeLlmGateways::bind($this->app)->willAnswerText('Hello.');
// Your code that calls app(LlmGateways::class)->make(...) now gets $fake, the library's FakeGateway,
// and so does app(Contract\Gateway::class). The entry id, base URL and settings are still checked.
```

`app(FakeLlmGateways::class)->made()` lists what was asked (never the credentials).

### A settings form

```php
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\Validation\EntryRules;

$entry = app(Catalogue::class)->get($request->input('entry'));
$rules = ['base_url' => EntryRules::baseUrl($entry->preset)];
foreach (EntryRules::settings($entry->preset) as $key => $fieldRules) {
    $rules['settings.' . $key] = $fieldRules;
}
// Show $entry->preset->label, $entry->whatYouNeed, the fields' labels, dataLocation and storageNote beside the form.
// Once the fields pass: app(LlmGateways::class)->resolveBaseUrl(...) for the one check across fields.
```

### The connection check

```bash
php artisan llm-gateway:check mistral mistral-small-latest            # asks for the key, shows nothing
php artisan llm-gateway:check vertex-ai gemini-example --setting=project=my-project --setting=location=europe-west4
php artisan llm-gateway:check openai-compatible my-model --no-key --base-url=https://llm.example.internal/v1
```

It runs the library's check through the same transport, rule and events, sends only the library's fixed test texts,
and prints yes, no, not supported or not run for sign-in, model, tool call, structured answer and stream, with the
reason, the provider's code and the HTTP status. The key can also be given with `--key`, which leaves it in your shell
history. Exit code 0 when all passed.

### The architecture test for your application

```php
use OrganiseYou\LlmGatewayLaravel\Architecture\ProviderLeaks;

it('names no provider outside the config', function () {
    expect(ProviderLeaks::in([app_path(), base_path('routes')], allowed: [app_path('Legacy/')]))->toBe([]);
});
```

It reports, as `path:line: what`, a provider's name (from the library's list), a class of a provider's adapter or
catalogue entry, and a word of a wire format (`chat/completions`, `tool_choice`, …; add your own with `wireWords:`).
`readComments: false` reads only code and strings.

### Your own entry

A class that implements `Catalogue\Definition` (`preset()`, `whatYouNeed()`, `factsRead()`), named in
`custom_entries`. Its id must not be a shipped one. How to build a `Preset` is in the library's README.

## The entries

Generated from the entry classes. "Facts read" is the date the library last read the provider's documentation for
it; the library's `docs/providers/<provider>.md` holds the sources. Each entry is held equal to the library's tested
copy; the library's design has two more rows, `azure-openai` and `kyutai`, for which it has no definition yet.

| Id | Label | Address | Sign-in | What you need | Facts read |
|---|---|---|---|---|---|
| `openai` | OpenAI Platform (ChatGPT) | fixed | bearer_key | An API key of a project in your organization on the OpenAI Platform; the organization id and the project id only when you belong to more than one organization or use a legacy user key. The address is fixed. The model: a name from the model list your key gives. | 2026-12-16 |
| `openai-eu` | OpenAI Platform (ChatGPT), Europe | fixed | bearer_key | An API key of a project on the OpenAI Platform that allows residency in Europe, for which OpenAI's sales team must first make the organization eligible; the organization id and the project id only when you belong to more than one organization or use a legacy user key. The address is fixed (eu.api.openai.com). The model: a name from the model list your key gives. | 2026-12-16 |
| `claude` | Claude (Anthropic) | fixed | bearer_key, header_key | An API key from the "API keys" page of the Claude Console; the workspace id (wrkspc_…) only when the key is not tied to one workspace. The address is fixed. The model: a name from the model list your key gives. | 2026-11-27 |
| `gemini` | Gemini (Gemini API) | fixed | header_key | An API key from the API-keys page of Google AI Studio; its project must be on paid billing for use with people in the EEA, Switzerland or the UK. The address is fixed. The model: a bare id such as gemini-<version>-<tier>, from the model list your key gives. | 2026-11-27 |
| `vertex-ai` | Gemini (Google Cloud / Vertex AI) | default, may be replaced | bearer_token | A Google Cloud project with billing and the API switched on: its project id and a region such as europe-west3, or, for the global endpoint or the us multi-region, that whole base URL instead of the region. An access token of a service account with the permission aiplatform.endpoints.predict, which your application supplies (it lasts one hour by default). The model: a bare id such as gemini-<version>-<tier>; this entry lists no models, so the name is typed. | 2026-11-27 |
| `vertex-ai-eu` | Gemini (Google Cloud / Vertex AI), EU multi-region | fixed | bearer_token | A Google Cloud project with billing and the API switched on, and its project id. An access token of a service account with the permission aiplatform.endpoints.predict, which your application supplies (it lasts one hour by default). The address is fixed (the EU multi-region). The model: a bare id such as gemini-<version>-<tier>; this entry lists no models, so the name is typed. | 2026-11-27 |
| `cohere` | Cohere | default, may be replaced | bearer_key | An API key from the dashboard (dashboard.cohere.com/api-keys): a free trial key, which is limited, or a paid production key, which an organisation admin makes. The address is api.cohere.com, or the endpoint URL of your Model Vault. The model: a name from the model list your key gives. | 2026-11-27 |
| `aleph-alpha` | Aleph Alpha (PhariaAI) | you give it | bearer_key | The address of your PhariaAI inference API, exactly as your administrator gave it, with or without /v1 (the hosted access, by invitation only, has an address sent to you by mail). A bearer token, made by an administrator for a service account in PhariaOS or copied from your profile in PhariaStudio; keys of the hosted access end after 30 days. The model: any model your administrator enabled for chat. | 2026-11-27 |
| `silo-ai` | Silo AI (AMD) | you give it | none, bearer_key | The address of your own server that speaks the OpenAI chat-completions format, for example vLLM, running one of Silo AI's open models; the key you set on that server, only if it asks for one. The model: the name your server serves, for example LumiOpen/Llama-Poro-2-8B-Instruct. | 2026-11-27 |
| `lighton` | LightOn (Paradigm) | default, may be replaced | bearer_key | An API key, made in Paradigm from your profile menu under "API Keys" or by an administrator in the admin panel. The address is LightOn's, or that of your own instance with the same path ending in /api/v3. The model: its technical name as your instance lists it. | 2026-11-27 |
| `pleias` | Pleias | you give it | none, bearer_key | The address of your own OpenAI-compatible server, for example vLLM or llama.cpp, running one of Pleias's open models; the key you set on that server, only if it asks for one. The model: the name your server serves, for example PleIAs/Baguettotron. | 2026-11-27 |
| `mistral` | Mistral | fixed | bearer_key | An API key, made in the Studio console (console.mistral.ai) under "API Keys"; it has an expiry date. The address is fixed. The model: a name from the model list your key gives. | 2026-11-27 |
| `mistral-eu` | Mistral, Europe | fixed | bearer_key | An API key from the Studio console (console.mistral.ai). The address is fixed (api.eu.mistral.ai). The model: a name from the model list of this address, since the models can differ per region. | 2026-11-27 |
| `stackit` | STACKIT | fixed | bearer_key | An AI Model Serving auth token, made in the STACKIT portal in your project under "AI Model Serving" with "Create token"; it is shown once. The address is fixed (region eu01). The model: a model id as STACKIT lists it, for example openai/gpt-oss-120b. | 2026-11-27 |
| `grok` | Grok (xAI) | fixed | bearer_key | An API key of your team, made on the "API Keys" page of the xAI Console (console.x.ai). The address is fixed. The model: a name from the model list your key gives. | 2026-12-16 |
| `kimi` | Kimi (Moonshot AI), international | fixed | bearer_key | An API key made on the API Keys page of the console of Kimi's international platform (platform.kimi.ai); the account needs a top-up before the current models work, and a key of the platform for mainland China does not work here. The address is fixed. The model: a name from the model list your key gives. | 2026-11-27 |
| `kimi-cn` | Kimi (Moonshot AI), mainland China | fixed | bearer_key | An API key made in the console of Kimi's platform for mainland China (platform.kimi.com); a key of the international platform does not work here. The address is fixed. The model: a name from the model list your key gives. | 2026-11-27 |
| `lm-studio` | LM Studio | default, may be replaced | none, bearer_key | The address of LM Studio's local server, by default http://localhost:1234/v1: start it with the "Start server" switch in the Developer tab, or lms server start. No key, unless you switched on "Require Authentication" in the server settings; then a token made there under "Manage Tokens". The model: any chat model you downloaded in LM Studio. | 2026-11-27 |
| `openai-compatible` | Other, OpenAI-compatible | you give it | none, bearer_key | The address of a server you choose that speaks the OpenAI chat-completions format; a key only if that server asks for one. The model: the name of the model that server serves. | 2026-11-27 |

## Live checks

A person runs `php artisan llm-gateway:check` by hand, with a real key, in an application that has the package; the
test suite never does. State on 2026-12-16: **none has been run.**

| Entry | Run on | Model | Result |
|---|---|---|---|
| `openai` | not run | | |
| `openai-eu` | not run | | |
| `claude` | not run | | |
| `gemini` | not run | | |
| `vertex-ai` | not run | | |
| `vertex-ai-eu` | not run | | |
| `cohere` | not run | | |
| `aleph-alpha` | not run | | |
| `silo-ai` | not run | | |
| `lighton` | not run | | |
| `pleias` | not run | | |
| `mistral` | not run | | |
| `mistral-eu` | not run | | |
| `stackit` | not run | | |
| `grok` | not run | | |
| `kimi` | not run | | |
| `kimi-cn` | not run | | |
| `lm-studio` | not run | | |
| `openai-compatible` | not run | | |

## Development

```bash
composer install
composer check    # Pint check, PHPStan level 8 with Larastan, and the tests
```

Without PHP on the machine, in Docker from the package folder:

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 composer install
docker run --rm -v "$PWD":/app -w /app composer:2 composer check
```

The tests compare every entry with the library's copy under `vendor/organiseyou/llm-gateway/tests/Presets` and run
the library's shared test set on every entry with the library's own fixtures (`docs/plan/decisions.md`, LB-D4).

## Licence

MIT, see [LICENSE](LICENSE).
