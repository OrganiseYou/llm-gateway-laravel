# Changelog

All notable changes to this package are written here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-12-17

The first version, on `organiseyou/llm-gateway` ^0.2 and Laravel 12. The `mistral` and `mistral-eu` entries set
`single_tool_call: native`, as the library's copies do since 0.2.0. **Not run against a real provider**: every test
uses Laravel's HTTP fake, Guzzle's mock handler or the library's fake transport.

### Added

- The catalogue: 19 entries copied one to one from the library's tested definitions (`tests/Presets` of 0.1.0), each
  with what a customer needs to connect and the date its facts were read; switched on and given adapter options per
  entry in config; your own entries through `custom_entries`. Tests hold every entry equal to the library's copy and
  run the library's shared test set on each.
- `LlmGateways::make()`: a `Contract\Gateway` from an entry id, credentials, a base URL, settings and an optional
  retry policy; `resolveBaseUrl()`.
- The transport on Laravel's HTTP client: no redirect followed, no host changed, every status returned, no proxy, no
  cookies, connect and attempt timeouts; the sign-in added under everything Laravel and the application see.
- `Transport\OutboundRule`, the application's rule on every request; without one no gateway is built.
- `Events\AttemptStarted` and `Events\AttemptFinished`, carrying the library's reports; the redactor hook
  `Redaction\RedactsSecrets`; the library's clock on Laravel's `Sleep`.
- `Loop\DispatchingToolLoop` and `Events\ToolLoopEvent`.
- `Testing\FakeLlmGateways::bind()`: the library's fake gateway in one call.
- `php artisan llm-gateway:check`: the library's connection check for one entry, model and key.
- `Validation\EntryRules`: validation rules from an entry's fields and address rule.
- `Architecture\ProviderLeaks`: the scan an application runs to keep provider names, classes and wire words out of its
  code.

[Unreleased]: https://github.com/OrganiseYou/llm-gateway-laravel/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/OrganiseYou/llm-gateway-laravel/releases/tag/v0.1.0
