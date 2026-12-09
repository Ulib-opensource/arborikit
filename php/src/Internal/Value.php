<?php

declare(strict_types=1);

namespace Arborikit\Internal;

/**
 * Rendu texte d'une valeur quelconque — utilitaire interne.
 *
 * Les nœuds acceptent n'importe quelle donnée (`mixed`) : il faut donc un
 * `__toString()` qui ne casse jamais, y compris pour un tableau, un booléen,
 * `null` ou un objet sans `__toString()`.
 *
 * @internal
 */
final class Value
{
    private function __construct()
    {
    }

    public static function text(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_string($value) || is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if ($value instanceof \Stringable) {
            return (string) $value;
        }
        if (is_array($value)) {
            return self::arrayText($value);
        }
        if (is_object($value)) {
            return get_debug_type($value) . '#' . spl_object_id($value);
        }

        return get_debug_type($value);
    }

    /**
     * @param array<array-key, mixed> $value
     */
    private static function arrayText(array $value): string
    {
        $parts = [];
        foreach ($value as $key => $item) {
            $parts[] = is_int($key)
                ? self::text($item)
                : self::text($key) . ': ' . self::text($item);
        }

        return '[' . implode(', ', $parts) . ']';
    }
}
