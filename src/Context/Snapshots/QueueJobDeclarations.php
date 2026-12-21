<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Snapshots;

use ParseError;
use PhpToken;

/** Reads a narrow subset of PHP declarations without loading application code. */
final class QueueJobDeclarations
{
    public const array QUEUE_INTERFACES = [
        'illuminate\contracts\queue\shouldqueue',
        'illuminate\contracts\queue\shouldqueueaftercommit',
    ];

    public const array INTERFACES = [
        ...self::QUEUE_INTERFACES,
        'illuminate\contracts\queue\shouldbeunique',
        'illuminate\contracts\queue\shouldbeuniqueuntilprocessing',
    ];

    public const array TRAITS = ['illuminate\bus\queueable', 'illuminate\foundation\queue\queueable'];

    /** @return array{partial: bool, classes: list<string>, entries: list<array{class: string, interfaces: list<string>, traits: list<string>}>} */
    public static function inspect(string $source): array
    {
        $unsupported = ['partial' => true, 'classes' => [], 'entries' => []];

        try {
            $tokens = array_values(array_filter(PhpToken::tokenize($source, TOKEN_PARSE), static fn (PhpToken $token): bool => ! $token->isIgnorable()));
        } catch (ParseError) {
            return $unsupported;
        }

        $namespace = '';
        $namespaced = false;
        $imports = [];
        $entries = [];
        $classes = [];
        $partial = false;
        $abstract = false;
        for ($i = 0, $count = count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];

            if ($token->is(T_DECLARE)) {
                // Only a terminating semicolon is accepted, never a declare block.
                if (! self::skip($tokens, $i, [';'], ['(' => ')'])) {
                    return $unsupported;
                }
            } elseif ($token->is(T_NAMESPACE)) {
                if ($namespaced || ! ($tokens[$i + 1] ?? null)?->is([T_STRING, T_NAME_QUALIFIED]) || ($tokens[$i + 2]->text ?? null) !== ';') {
                    return $unsupported;
                }
                $namespaced = true;
                $namespace = $tokens[++$i]->text;
                $i++;
            } elseif ($token->is(T_USE)) {
                // PHP applies an import to names that follow it in this namespace block.
                if (($tokens[$i + 1] ?? null)?->is([T_FUNCTION, T_CONST])) {
                    if (! self::skip($tokens, $i, [';'], ['{' => '}'])) {
                        return $unsupported;
                    }

                    continue;
                }
                do {
                    $name = $tokens[++$i] ?? null;

                    if (! $name?->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                        return $unsupported;
                    }
                    $parts = explode('\\', $name->text);
                    $alias = end($parts);

                    if (($tokens[$i + 1] ?? null)?->is(T_AS)) {
                        $i += 2;
                        $alias = $tokens[$i]->text;
                    }
                    $alias = strtolower($alias);

                    if (isset($imports[$alias])) {
                        return $unsupported;
                    }
                    $imports[$alias] = ltrim($name->text, '\\');
                    $separator = $tokens[++$i]->text ?? null;
                } while ($separator === ',');

                if ($separator !== ';') {
                    return $unsupported;
                }
            } elseif ($token->is(T_ATTRIBUTE)) {
                if (! self::skip($tokens, $i, [ord(']')], ['[' => ']'])) {
                    return $unsupported;
                }
            } elseif ($token->is(T_ABSTRACT)) {
                $abstract = true;
            } elseif ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
                $class = $tokens[++$i]->text;
                $qualified = $namespace === '' ? $class : $namespace.'\\'.$class;
                $classes[] = strtolower($qualified);
                $interfaces = [];
                $extends = ($tokens[$i + 1] ?? null)?->is(T_EXTENDS) === true;

                if (! self::skip($tokens, $i, ['{', T_IMPLEMENTS])) {
                    return $unsupported;
                }

                if ($tokens[$i]->is(T_IMPLEMENTS)) {
                    do {
                        $interfaces[] = self::resolve($tokens[++$i]->text, $namespace, $imports);
                        $separator = $tokens[++$i]->text;
                    } while ($separator === ',');
                }
                $eligible = $token->is(T_CLASS) && ! $abstract && array_intersect($interfaces, self::QUEUE_INTERFACES) !== [];
                $traits = [];

                if (! self::classBody($tokens, $i, $eligible, $namespace, $imports, $traits)) {
                    return $unsupported;
                }

                if ($eligible) {
                    $entries[] = [
                        'class' => $qualified,
                        'interfaces' => self::allowlisted($interfaces, self::INTERFACES),
                        'traits' => self::allowlisted($traits, self::TRAITS),
                    ];
                } elseif ($token->is(T_CLASS) && ! $abstract && ($extends || array_diff($interfaces, self::INTERFACES) !== [])) {
                    $partial = true;
                }
                $abstract = false;
            } elseif (! $token->is([T_FINAL, T_READONLY, ';'])) {
                // Executable file scope and conditional declarations are outside this grammar.
                return $unsupported;
            }
        }

        return ['partial' => $partial, 'classes' => $classes, 'entries' => $entries];
    }

    /**
     * @param  list<PhpToken>  $tokens
     * @param  array<string, string>  $imports
     * @param  list<string>  $traits
     */
    private static function classBody(array $tokens, int &$i, bool $eligible, string $namespace, array $imports, array &$traits): bool
    {
        while (isset($tokens[++$i])) {
            $token = $tokens[$i];

            if ($token->id === ord('}')) {
                return true;
            }

            if ($eligible && $token->is(T_USE)) {
                do {
                    $name = $tokens[++$i] ?? null;

                    if (! $name?->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE])) {
                        return false;
                    }
                    $traits[] = self::resolve($name->text, $namespace, $imports);
                    $separator = $tokens[++$i]->text ?? null;
                } while ($separator === ',');

                if ($separator === ';') {
                    continue;
                }

                if ($separator !== '{') {
                    return false;
                }
                $token = $tokens[$i];
            }

            if ($token->is(['{', '(', '[', T_ATTRIBUTE])) {
                $close = match ($token->text) {
                    '{' => '}',
                    '(' => ')',
                    default => ']',
                };

                if (! self::skip($tokens, $i, [ord($close)], ['{' => '}', '(' => ')', '[' => ']', T_ATTRIBUTE => ']', T_CURLY_OPEN => '}', T_DOLLAR_OPEN_CURLY_BRACES => '}'])) {
                    return false;
                }
            }
        }

        return false;
    }

    /**
     * @param  list<PhpToken>  $tokens
     * @param  list<string|int>  $ends
     * @param  array<string|int, string>  $nested
     */
    private static function skip(array $tokens, int &$i, array $ends, array $nested = []): bool
    {
        $stack = [];
        while (isset($tokens[++$i])) {
            $token = $tokens[$i];

            if ($stack === [] && $token->is($ends)) {
                return true;
            }
            $close = $nested[$token->id] ?? ($token->id < 256 ? ($nested[$token->text] ?? null) : null);

            if ($close !== null) {
                $stack[] = $close;
            } elseif ($stack !== [] && $token->id === ord($stack[array_key_last($stack)])) {
                array_pop($stack);
            }
        }

        return false;
    }

    /** @param array<string, string> $imports */
    private static function resolve(string $name, string $namespace, array $imports): string
    {
        if (str_starts_with($name, '\\')) {
            return strtolower(substr($name, 1));
        }
        $prefix = $namespace === '' ? '' : $namespace.'\\';

        if (str_starts_with(strtolower($name), 'namespace\\')) {
            return strtolower($prefix.substr($name, 10));
        }
        $parts = explode('\\', $name, 2);
        $import = $imports[strtolower($parts[0])] ?? null;

        return strtolower($import === null ? $prefix.$name : $import.(isset($parts[1]) ? '\\'.$parts[1] : ''));
    }

    /**
     * @param  list<string>  $names
     * @param  list<string>  $allowed
     * @return list<string>
     */
    private static function allowlisted(array $names, array $allowed): array
    {
        $result = array_values(array_intersect($allowed, $names));
        sort($result, SORT_STRING);

        return $result;
    }
}
