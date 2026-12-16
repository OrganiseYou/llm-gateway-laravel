<?php

declare(strict_types=1);

// The briefing's section 4, as tests on the code of the package.

/**
 * @return list<string> every PHP file of src and config
 */
function shippedFiles(): array
{
    $root = dirname(__DIR__, 2);
    $files = [$root . '/config/llm-gateway.php'];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src', FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file instanceof SplFileInfo && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
    sort($files);

    return $files;
}

/**
 * @return list<PhpToken> the tokens of the code, without whitespace and comments
 */
function codeTokens(string $file): array
{
    return array_values(array_filter(PhpToken::tokenize((string) file_get_contents($file)), fn(PhpToken $token): bool => ! $token->isIgnorable()));
}

it('declares strict types in every file', function (): void {
    foreach (shippedFiles() as $file) {
        expect(str_contains((string) file_get_contents($file), 'declare(strict_types=1);'))->toBeTrue($file);
    }
});

it('opens no connection outside the transport (rule 3)', function (): void {
    $forbidden = ['curl_init', 'curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen', 'stream_socket_client', 'socket_connect', 'fopen', 'file_get_contents', 'get_headers'];
    foreach (shippedFiles() as $file) {
        if (str_contains($file, '/src/Transport/') || str_ends_with($file, '/src/Architecture/ProviderLeaks.php')) {
            continue;
        }
        foreach (codeTokens($file) as $token) {
            expect(in_array(strtolower(ltrim($token->text, '\\')), $forbidden, true))->toBeFalse($file . ': ' . $token->text);
        }
        $code = (string) file_get_contents($file);
        expect(str_contains($code, 'Facades\Http') || str_contains($code, 'GuzzleHttp\Client'))->toBeFalse($file);
    }
});

it('reads no environment variable, file or database for a key (rules 1 and 2)', function (): void {
    foreach (shippedFiles() as $file) {
        $code = implode(' ', array_map(fn(PhpToken $token): string => $token->text, codeTokens($file)));
        foreach (['env (', 'getenv (', '$_ENV', '$_SERVER', 'Illuminate\Database', 'Facades\DB', 'Facades\Cache', 'Facades\Log', 'Facades\Storage', 'Facades\Session', 'Eloquent'] as $word) {
            expect(str_contains($code, $word))->toBeFalse($file . ': ' . $word);
        }
    }
    expect(is_dir(dirname(__DIR__, 2) . '/database'))->toBeFalse('the package has no migration');
});

it('keeps no state in a static property (rule 5)', function (): void {
    foreach (shippedFiles() as $file) {
        $tokens = codeTokens($file);
        foreach ($tokens as $index => $token) {
            if ($token->is(T_STATIC) && ($tokens[$index + 1] ?? null)?->is(T_VARIABLE)) {
                throw new RuntimeException($file . ' has a static property.');
            }
        }
    }
    expect(true)->toBeTrue();
});

it('builds and reads no provider JSON (rule 7)', function (): void {
    foreach (shippedFiles() as $file) {
        if (str_contains($file, '/src/Catalogue/') || str_contains($file, '/config/')) {
            continue;
        }
        foreach (codeTokens($file) as $token) {
            expect(in_array(strtolower($token->text), ['json_encode', 'json_decode'], true))->toBeFalse($file);
        }
    }
});
