<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\Validation\EntryRules;

/**
 * @param array<string, mixed> $data
 * @return array<string, list<string>>
 */
function errorsFor(string $entry, array $data): array
{
    $preset = Catalogue::everyShippedEntry()->preset($entry);
    $rules = ['base_url' => EntryRules::baseUrl($preset)];
    foreach (EntryRules::settings($preset) as $key => $fieldRules) {
        $rules['settings.' . $key] = $fieldRules;
    }

    return Validator::make($data, $rules)->errors()->toArray();
}

it('accepts what the library accepts', function (string $entry, array $data): void {
    expect(errorsFor($entry, $data))->toBe([]);
})->with([
    'claude, with a workspace' => ['claude', ['settings' => ['workspace_id' => 'wrkspc_example01']]],
    'claude, without' => ['claude', ['settings' => []]],
    'openai, both ids' => ['openai', ['settings' => ['organization' => 'org-example01', 'project' => 'proj_example01']]],
    'vertex-ai, project and region' => ['vertex-ai', ['settings' => ['project' => 'example-project', 'location' => 'europe-west4']]],
    'vertex-ai-eu, its project' => ['vertex-ai-eu', ['settings' => ['project' => 'example-project']]],
    'openai-compatible, an address' => ['openai-compatible', ['base_url' => 'https://llm.example.test/v1']],
    'lm-studio, no address' => ['lm-studio', []],
    'lm-studio, its own address' => ['lm-studio', ['base_url' => 'http://localhost:1234/v1']],
]);

it('refuses what the library refuses, without repeating the value', function (string $entry, array $data, string $key): void {
    $errors = errorsFor($entry, $data);

    expect($errors)->toHaveKey($key)
        ->and(json_encode($errors, JSON_THROW_ON_ERROR))->not->toContain('evil');
})->with([
    'a workspace of the wrong form' => ['claude', ['settings' => ['workspace_id' => 'evil-workspace']], 'settings.workspace_id'],
    'a region of the wrong form' => ['vertex-ai', ['settings' => ['project' => 'example-project', 'location' => 'evil.example.test']], 'settings.location'],
    'a project that would move the address' => ['vertex-ai-eu', ['settings' => ['project' => 'evil/../x']], 'settings.project'],
    'a required project left out' => ['vertex-ai-eu', ['settings' => []], 'settings.project'],
    'an id of the wrong form' => ['openai', ['settings' => ['organization' => 'evil org']], 'settings.organization'],
    'a base URL for a fixed address' => ['mistral', ['base_url' => 'https://evil.example.test/v1'], 'base_url'],
    'no base URL where one is needed' => ['openai-compatible', [], 'base_url'],
    'a base URL with a query' => ['openai-compatible', ['base_url' => 'https://llm.example.test/v1?evil=1'], 'base_url'],
    'a base URL with user info' => ['lm-studio', ['base_url' => 'http://evil:pw@localhost:1234/v1'], 'base_url'],
]);
