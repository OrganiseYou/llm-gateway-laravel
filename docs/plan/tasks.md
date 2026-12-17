# Tasks

Slice S1, branch `slice/s1-bridge`: the first version (briefing section 3). Status: `done`, `open`, `needs-joris`.

| Id | Task | Status |
|---|---|---|
| LB-01 | Package skeleton: Composer, Pest on Testbench, PHPStan level 8 with Larastan, Pint, CI (`composer check` on PHP 8.4 and 8.5, gitleaks), this plan and the guide. | done |
| LB-02 | The preset catalogue: 19 entries copied from the library's `tests/Presets`, `Definition`, `Entry`, `Catalogue` with on/off and options per entry and the application's own entries, "what you need" and the date per entry; held equal to the library's copies; the library's shared test set on every entry. | done |
| LB-03 | The transport on Laravel's HTTP client with the application's outbound rule (B-4, B-5). | done |
| LB-04 | The service provider, the published config, `BridgeConfig`, `LlmGateways` and `GatewayBuilder`, the clock on `Sleep` (B-6), attempt events (B-7), the redactor hook. | done |
| LB-05 | `Testing\FakeLlmGateways`: one call binds the library's `FakeGateway`. | done |
| LB-06 | `llm-gateway:check`: the library's connection check for one entry, model and key. | done |
| LB-07 | Validation rules from an entry's `PresetField` list. | done |
| LB-08 | The tool loop with its events as Laravel events. | done |
| LB-09 | `Architecture\ProviderLeaks`, the scan an application runs (LR-44), and the package's own rules as tests. | done |
| LB-10 | README, CHANGELOG, licence. | done |
| LB-11 | Live check: run `php artisan llm-gateway:check <entry> <model>` by hand, in an application with the package installed and a real key, for every provider Joris has an account for, and fill in the README's table (briefing section 8, point 4). Never in the test suite. | needs-joris |
| LB-12 | Publish: push `main` and `slice/s1-bridge` to `OrganiseYou/llm-gateway-laravel`, open the pull request (CI runs there for the first time), merge, tag `v0.1.0`, submit to Packagist. Done 2026-12-16: pushed, draft pull request #1, on Packagist (only `dev-main` until the tag). Left: CI, merge, tag `v0.1.0`. | needs-joris |
| LB-13 | Confirm or change the `proposed` decisions in `decisions.md`, in particular LB-D2 (which entries; `azure-openai` and `kyutai` left out), LB-D4 (the comparison through the library's archive), LB-D8 (sign-in added under Laravel's client) and LB-D12 (`stream_bodies` default). | needs-joris |
| LB-14 | Move `organiseyou/llm-gateway` to ^0.2 once the library releases the neutral parallel-tool-calls and strict-tools fields (OrganiseYou task LLM-03, design B-8); copy any entry the library changed, and re-run the comparison. | open, waits for the library |
| LB-15 | Add `azure-openai` (and `kyutai`, if wanted) when the library has a worked definition for it. | open, waits for the library |
| LB-16 | After the first CI run: check that the gitleaks job and both PHP versions pass on GitHub (only checked locally in Docker so far). | open, after LB-12 |
