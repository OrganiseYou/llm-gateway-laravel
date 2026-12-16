<?php

declare(strict_types=1);

use OrganiseYou\LlmGatewayLaravel\Architecture\ProviderLeaks;

// The scan an application runs (LR-44), proved on samples; and the package's own rule: no provider name in src
// outside the catalogue (briefing 3.1: in a catalogue entry and in the documentation, nowhere else).

function packageFiles(string $folder): string
{
    return dirname(__DIR__, 2) . '/' . $folder;
}

it('names no provider, class or wire word in src outside the catalogue', function (): void {
    $src = packageFiles('src');
    $findings = ProviderLeaks::in([$src], [$src . '/Catalogue/']);

    expect($findings)->toBe([]);
    expect(count(glob($src . '/*/*.php') ?: []))->toBeGreaterThan(10, 'the rule must have read the files');
});

it('finds a provider name, a provider class and a wire word', function (string $code, string ...$found): void {
    expect(ProviderLeaks::findingsIn("<?php\n" . $code))->toBe(array_map(fn(string $what): string => '2: ' . $what, $found));
})->with([
    'an entry id in a string' => ['$gateway = $gateways->make("mistral", $key);', 'mistral'],
    'a name in a class' => ['final class ClaudePrompt {}', 'Claude'],
    'a vendor' => ['$a = "open_ai";', 'open_ai'],
    'a name in a comment' => ['// Gemini wants it so.', 'Gemini'],
    'a plain word that is a product, capitalised in a comment' => ['// As Paradigm says.', 'Paradigm'],
    'a wire word' => ['$body = ["tool_choice" => "auto"];', 'tool_choice'],
    'an address of a format' => ['$url = $base . "/chat/completions";', 'chat/completions'],
    'an adapter class' => ['$a = OrganiseYou\LlmGateway\Adapter\Anthropic\MessagesAdapter::class;', 'Anthropic', 'OrganiseYou\LlmGateway\Adapter\Anthropic'],
    'an entry class, in a string' => ['$a = "OrganiseYou\\\\LlmGatewayLaravel\\\\Catalogue\\\\Entries\\\\Stackit";', 'OrganiseYou\\\\LlmGatewayLaravel\\\\Catalogue\\\\Entries\\\\Stackit', 'Stackit'],
]);

it('does not take a neutral word for a provider', function (string $code): void {
    expect(ProviderLeaks::findingsIn("<?php\n" . $code))->toBe([]);
})->with([
    'the neutral contract' => ['use OrganiseYou\LlmGateway\Contract\Gateway; $gateway->complete($request);'],
    'the shared adapter code' => ['use OrganiseYou\LlmGateway\Adapter\Shared\AbstractAdapter;'],
    'plain words' => ['// A new paradigm; the parts are coherent; a silo and a studio.'],
    'a word that holds a wire word' => ['$my_tool_choices = 1;'],
]);

it('reads the comments only when asked, and takes the application\'s own wire words', function (): void {
    expect(ProviderLeaks::findingsIn("<?php\n// Mistral\n\$a = 1;", readComments: false))->toBe([])
        ->and(ProviderLeaks::findingsIn("<?php\n\$a = 'completion_args';", wireWords: ['completion_args']))->toBe(['2: completion_args']);
});

it('reads folders and files, skips the allowed ones, and names path and line', function (): void {
    $folder = sys_get_temp_dir() . '/provider-leaks-' . bin2hex(random_bytes(4));
    mkdir($folder . '/allowed', 0o777, true);
    file_put_contents($folder . '/A.php', "<?php\n\n\$entry = 'kimi';\n");
    file_put_contents($folder . '/view.blade.php', "<p>Grok</p>\n");
    file_put_contents($folder . '/allowed/B.php', "<?php\n\$entry = 'kimi';\n");

    try {
        expect(ProviderLeaks::in([$folder], [$folder . '/allowed/']))->toBe([
            $folder . '/A.php:3: kimi',
            $folder . '/view.blade.php:1: Grok',
        ]);
    } finally {
        array_map('unlink', [$folder . '/A.php', $folder . '/view.blade.php', $folder . '/allowed/B.php']);
        rmdir($folder . '/allowed');
        rmdir($folder);
    }
});
