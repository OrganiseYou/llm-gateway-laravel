<?php

declare(strict_types=1);

use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\OpenAiCompatible;
use OrganiseYou\LlmGatewayLaravel\Catalogue\ProviderNames;

// The library keeps its own copy of every entry under tests/Presets, where its tests prove it on the adapters
// (the library's decision G140). These tests hold the two copies equal, so a fact is changed in the library first and
// copied here. The library's copy is read from the installed package: its archive on Packagist holds tests/
// (decision LB-D4 of docs/plan/decisions.md).

function libraryDirectory(): string
{
    $directory = dirname(__DIR__, 2) . '/vendor/organiseyou/llm-gateway';
    if (! is_dir($directory . '/tests/Presets')) {
        throw new RuntimeException('The installed library has no tests/Presets: the comparison cannot run (decision LB-D4).');
    }

    return $directory;
}

/**
 * @return array<string, array{class-string<Definition>, string}> the entry, and the class of the library's copy
 */
function entryPairs(): array
{
    $pairs = [];
    foreach (Catalogue::SHIPPED as $definition) {
        $short = substr($definition, strrpos($definition, '\\') + 1);
        $pairs[$short] = [$definition, 'OrganiseYou\\LlmGateway\\Tests\\Presets\\' . $short];
    }

    return $pairs;
}

it('has an entry for every definition of the library, and no other', function (): void {
    $library = array_map(fn(string $file): string => basename($file, '.php'), glob(libraryDirectory() . '/tests/Presets/*.php') ?: []);
    sort($library);
    $mine = array_keys(entryPairs());
    sort($mine);

    expect($mine)->toBe($library)->and($mine)->toHaveCount(19);
});

it('builds the same preset as the library\'s copy', function (string $definition, string $library): void {
    assert(class_exists($definition) && class_exists($library));
    /** @var class-string<Definition> $definition */
    $preset = $definition::preset();
    /** @var Preset $theirs */
    $theirs = $library::preset();

    expect($theirs)->toBeInstanceOf(Preset::class)
        ->and($preset)->toEqual($theirs)
        ->and(serialize($preset))->toBe(serialize($theirs));
})->with(entryPairs());

it('has the same constants as the library\'s copy', function (string $definition, string $library): void {
    assert(class_exists($definition) && class_exists($library));
    expect((new ReflectionClass($definition))->getConstants())->toBe((new ReflectionClass($library))->getConstants());
})->with(entryPairs());

it('has the same static methods as the library\'s copy, and the two of the catalogue', function (string $definition, string $library): void {
    assert(class_exists($definition) && class_exists($library));
    $methods = fn(string $class): array => class_exists($class) ? array_map(
        fn(ReflectionMethod $method): string => $method->getName(),
        (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_STATIC | ReflectionMethod::IS_PUBLIC),
    ) : [];
    $mine = $methods($definition);
    sort($mine);
    $theirs = [...$methods($library), 'factsRead', 'whatYouNeed'];
    sort($theirs);

    expect($mine)->toBe($theirs);
})->with(entryPairs());

it('gives as the date its facts were read the last date the library\'s copy names', function (string $definition, string $library): void {
    assert(class_exists($definition) && class_exists($library));
    $file = (new ReflectionClass($library))->getFileName();
    preg_match_all('/(?:read on|on) (\d{4}-\d{2}-\d{2})/', (string) file_get_contents((string) $file), $dates);
    // The one definition without a provider file takes its values from the library's design, written with the
    // definitions on 2026-11-27.
    $last = $dates[1] === [] ? ($definition === OpenAiCompatible::class ? '2026-11-27' : 'no date') : max($dates[1]);

    /** @var class-string<Definition> $definition */
    expect($definition::factsRead())->toBe($last);
})->with(entryPairs());

it('holds the same provider names as the library\'s architecture test', function (): void {
    $text = (string) file_get_contents(libraryDirectory() . '/tests/Architecture/ProviderNamesTest.php');
    preg_match('/function providerNames\(\): array\s*\{\s*return \[(.*?)\];/s', $text, $body);
    expect($body)->toHaveKey(1);

    $theirs = eval('return [' . ($body[1] ?? '') . '];');

    expect(ProviderNames::ALL)->toBe($theirs);
});
