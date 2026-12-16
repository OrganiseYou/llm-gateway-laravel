<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Architecture;

use FilesystemIterator;
use InvalidArgumentException;
use LogicException;
use OrganiseYou\LlmGatewayLaravel\Catalogue\ProviderNames;
use PhpToken;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The architecture test an application runs (the library's requirement LR-44): it lists every place in the given
 * files where a provider's name, a provider's class or a provider's wire format is used. Provider names and
 * settings belong in the config and in the two packages; the application asks capabilities, never who answers.
 *
 * In a Pest test of the application:
 *
 *     expect(ProviderLeaks::in([app_path(), base_path('routes')]))->toBe([]);
 *
 * Every file under a folder is read, of any kind. A PHP file is read as tokens: names count in its code, its strings
 * and its comments (a name that is also a plain word only capitalised in a comment), wire words and classes in its
 * code and strings. Another file is read as code.
 */
final readonly class ProviderLeaks
{
    /**
     * The classes that name a provider: the adapter of one format (the shared adapter code is neutral) and the
     * shipped catalogue entries; written with one backslash in code, with two in a string.
     */
    public const array CLASS_PATTERNS = [
        '/OrganiseYou\\\\{1,2}LlmGateway\\\\{1,2}Adapter\\\\{1,2}(?!Shared\b)[A-Za-z]+/',
        '/OrganiseYou\\\\{1,2}LlmGatewayLaravel\\\\{1,2}Catalogue\\\\{1,2}Entries\\\\{1,2}[A-Za-z]+/',
    ];

    /**
     * @param list<string> $paths files and folders to read
     * @param list<string> $allowed files and folders under them that may name a provider (the config, a file on its
     *                              way out); compared as the start of the path
     * @param list<string> $wireWords more words of a wire format to look for, beside ProviderNames::WIRE_WORDS
     * @param bool $readComments false to read only the code and the strings of a PHP file
     * @return list<string> one line per finding: `path:line: what was found`
     */
    public static function in(array $paths, array $allowed = [], array $wireWords = [], bool $readComments = true): array
    {
        $findings = [];
        foreach (self::files($paths) as $file) {
            foreach ($allowed as $prefix) {
                if (str_starts_with($file, $prefix)) {
                    continue 2;
                }
            }
            $text = file_get_contents($file);
            if ($text === false) {
                throw new InvalidArgumentException('The file ' . $file . ' could not be read.');
            }
            foreach (self::findingsIn($text, str_ends_with($file, '.php'), $wireWords, $readComments) as $finding) {
                $findings[] = $file . ':' . $finding;
            }
        }

        return $findings;
    }

    /**
     * The findings in one text, each as `line: what was found`, in the order of the lines.
     *
     * @param list<string> $wireWords
     * @return list<string>
     */
    public static function findingsIn(string $text, bool $isPhp = true, array $wireWords = [], bool $readComments = true): array
    {
        $parts = $isPhp ? self::codeAndComments($text) : ['code' => $text, 'comments' => ''];
        if (! $readComments) {
            $parts['comments'] = '';
        }

        $found = [];
        foreach (ProviderNames::ALL as [$how, $names]) {
            foreach ($names as $name) {
                foreach ($parts as $part => $content) {
                    $pattern = match ($how) {
                        'anywhere' => '/' . preg_quote($name, '/') . '/i',
                        'phrase' => self::phrasePattern($name),
                        'word' => self::wordPattern($name),
                        default => self::wordPattern($name, $part === 'comments'),
                    };
                    self::collect($pattern, $content, $found);
                }
            }
        }
        foreach ([...ProviderNames::WIRE_WORDS, ...$wireWords] as $word) {
            self::collect('/(?<![A-Za-z0-9_])' . preg_quote($word, '/') . '(?![A-Za-z0-9_])/', $parts['code'], $found);
        }
        foreach (self::CLASS_PATTERNS as $pattern) {
            self::collect($pattern, $parts['code'], $found);
        }
        ksort($found);

        return array_values($found);
    }

    /**
     * @param array<string, string> $found
     */
    private static function collect(string $pattern, string $text, array &$found): void
    {
        if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE) === false) {
            throw new LogicException('A pattern of the provider names is not valid.');
        }
        foreach ($matches[0] as [$written, $at]) {
            $line = substr_count($text, "\n", 0, $at) + 1;
            $found[sprintf('%06d %s', $line, $written)] = $line . ': ' . $written;
        }
    }

    /**
     * The name as a word or as a hump of a longer name, in its spellings; with $capitalisedOnly the small spelling
     * is left out.
     */
    private static function wordPattern(string $name, bool $capitalisedOnly = false): string
    {
        $lower = strtolower($name);

        $spellings = [];
        foreach (array_unique([$name, ucfirst($lower), strtoupper($name), $lower]) as $spelling) {
            if ($capitalisedOnly && $spelling === $lower) {
                continue;
            }
            $quoted = preg_quote($spelling, '/');
            $spellings[] = match (true) {
                $spelling === strtoupper($name) => '(?<![A-Za-z])' . $quoted . '(?![A-Za-z])',
                $spelling[0] !== $lower[0] => '(?<![A-Z])' . $quoted . '(?![a-z])',
                default => '(?<![A-Za-z])' . $quoted . '(?![a-z])',
            };
        }

        return '/' . implode('|', $spellings) . '/';
    }

    /**
     * A name of two words, in any case, whatever joins them.
     */
    private static function phrasePattern(string $name): string
    {
        [$first, $second] = explode(' ', $name);
        $before = strlen($first) === 1 ? '(?<![A-Za-z])' : '';

        return '/' . $before . '(?i:' . preg_quote($first, '/') . ')[\s_.-]?(?i:' . preg_quote($second, '/') . ')(?![a-z])/';
    }

    /**
     * The code (with its strings) and the comments of a PHP text, each keeping the line numbers of the text.
     *
     * @return array{code: string, comments: string}
     */
    private static function codeAndComments(string $text): array
    {
        $parts = ['code' => '', 'comments' => ''];
        foreach (PhpToken::tokenize($text) as $token) {
            $isComment = $token->is([T_COMMENT, T_DOC_COMMENT]);
            $parts[$isComment ? 'comments' : 'code'] .= $token->text;
            $parts[$isComment ? 'code' : 'comments'] .= str_repeat("\n", substr_count($token->text, "\n"));
        }

        return $parts;
    }

    /**
     * @param list<string> $paths
     * @return list<string>
     */
    private static function files(array $paths): array
    {
        $files = [];
        foreach ($paths as $path) {
            if (is_file($path)) {
                $files[] = $path;

                continue;
            }
            if (! is_dir($path)) {
                throw new InvalidArgumentException('The path ' . $path . ' is neither a file nor a folder.');
            }
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file instanceof SplFileInfo && $file->isFile()) {
                    $files[] = $file->getPathname();
                }
            }
        }
        sort($files);

        return array_values(array_unique($files));
    }
}
