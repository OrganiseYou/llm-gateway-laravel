# LLM gateway for Laravel — guide for Claude

`organiseyou/llm-gateway-laravel` is the thin Laravel layer on top of the PHP library `organiseyou/llm-gateway`. It
holds the provider catalogue (the library ships no presets, its decision G140), builds a gateway the Laravel way (from
config, over Laravel's HTTP client, with the application's outbound rule on every request), and gives the small tools
around it: a fake for tests, a connection check command, attempt and tool-loop events, validation rules and an
architecture scan for the application.

Read first: the library's `docs/laravel-package-briefing.md` (what this package holds, section 4 "must never do",
section 8 "done when"), then [docs/plan/decisions.md](docs/plan/decisions.md) and
[docs/plan/tasks.md](docs/plan/tasks.md). The library's `README.md` and `CLAUDE.md` describe the contract this package
sits on; its rules apply here too.

## Stack

PHP 8.4, Laravel 12 only (`illuminate/*` ^12), `organiseyou/llm-gateway` ^0.1, Guzzle through Laravel's HTTP client.
Pest 4 on Orchestra Testbench 10, PHPStan level 8 with Larastan, Pint.

## Layout

```
src/Catalogue/Entries/   one class per provider entry: copied one to one from the library's tests/Presets
src/Catalogue/           the catalogue, the Definition interface, the provider names and wire words (catalogue data)
src/Transport/           the transport on Laravel's HTTP client and the OutboundRule contract
src/Events/              attempt events and the tool-loop event, each carrying the library's value
src/Loop/                the tool loop with its events dispatched
src/Console/             llm-gateway:check
src/Validation/          rules built from an entry's PresetField list
src/Testing/             FakeLlmGateways: the library's FakeGateway behind LlmGateways
src/Architecture/        ProviderLeaks: the scan an application runs (LR-44)
config/llm-gateway.php   the published config: retries, timeouts, transport, which entries are on
tests/Contract/          the library's shared test set on every entry, with the library's own fixtures
tests/Catalogue/         every entry equal to the library's copy; each builds, answers, streams and calls a tool
```

## Rules that are easy to break

- **A provider's name only in `src/Catalogue`, the config and the documentation.** `tests/Architecture` fails on a
  name, an adapter class or a wire word anywhere else in `src`.
- **An entry is a copy, never an edit.** A fact of a provider changes in the library first (its `tests/Presets` and
  `docs/providers/<provider>.md`), then is copied here; `tests/Catalogue/LibraryCopyTest.php` holds the two equal.
  Facts never come from memory.
- **No tenant, user, organisation, model, migration or database.** The application keeps keys and choices.
- **No secret where it can be read.** Not in the config, a log, an event, an exception or a queue payload. The sign-in
  headers are added by the innermost middleware of the transport, so Laravel's events, its fakes, the application's
  middleware and its outbound rule see `[secret]`.
- **No connection outside the transport**, no redirect followed, no host changed, no `env()`.
- **No provider JSON.** If an entry needs behaviour the adapters lack, that is a change in the library.
- **No limits, prices or prompts.** Those are the application's.
- **Tests never reach a provider.** `Http::preventStrayRequests()` is on in every Laravel test; a transport test puts
  Guzzle's `MockHandler` under everything. Keys in tests are made up (`test-key-not-a-real-one`).

## Commands

### Without PHP on the machine

PHP and Composer are not installed here; run them in Docker from the package folder. The `composer:2` image carries a
current PHP (8.5 when this was written); `composer.json` resolves packages as for PHP 8.4.

```bash
docker run --rm -u $(id -u):$(id -g) -v "$PWD":/app -w /app -e COMPOSER_HOME=/tmp/composer composer:2 composer install
docker run --rm -u $(id -u):$(id -g) -v "$PWD":/app -w /app -e COMPOSER_HOME=/tmp/composer composer:2 composer check
docker run --rm -u $(id -u):$(id -g) -v "$PWD":/app -w /app php:8.4-cli vendor/bin/pest <file>   # one file
# the same checks on PHP 8.4, the lowest supported version:
docker run --rm -u $(id -u):$(id -g) -v "$PWD":/app -w /app php:8.4-cli sh -c 'vendor/bin/pint --test && vendor/bin/phpstan analyse --no-progress --memory-limit=2G && vendor/bin/pest'
```

`composer check` is style check, PHPStan and the tests: run it once per task, before the commit.

## How to work

- One commit per task, titled `LB-07: Add validation rules from an entry's fields`. No `Co-Authored-By` or
  "generated with" lines. One branch per slice (`slice/s1-bridge`); never commit to `main`.
- When a choice comes up that the briefing and the decisions do not settle, choose what keeps the package thin and
  stateless, write it in `docs/plan/decisions.md` as `proposed` with one line of why, and go on.
- `declare(strict_types=1);` in every file, `final readonly` classes where they fit, no arrays where a value object of
  the library exists.
- Say when unsure about Laravel's, Guzzle's or the library's current API and read its source in `vendor/`.

## Never

Create a repository, push, tag, publish to Packagist, use a real key, or run a check against a real provider. A live
check is a person's job (`llm-gateway:check` by hand), and its result goes in the README's table.
