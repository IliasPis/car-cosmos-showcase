<?php

declare(strict_types=1);

namespace PartsFinder\Search;

/**
 * Everything that a typed word can mean, the most likely meaning first.
 *
 * The catalogue has one key for each word. Only the query is read in several ways,
 * and a later reading is used only if the earlier ones find nothing.
 */
final class Readings
{
    /** @return list<string> phonetic keys without repetitions */
    public static function of(string $word): array
    {
        $readings = [
            PhoneticKey::of($word),
            // "u" can be υ ("kalumma"), and "h" can be χ also in front of a consonant ("omihli").
            PhoneticKey::of(self::replace('/(?<![aeo])u/i', 'y', $word)),
            PhoneticKey::of(self::replace('/(?<![cdgkpt])h/i', 'x', $word)),
            PhoneticKey::of(KeyboardLayout::other($word)),
        ];

        return array_values(array_unique(array_filter($readings, static fn (string $key): bool => $key !== '')));
    }

    private static function replace(string $pattern, string $replacement, string $text): string
    {
        return preg_replace($pattern, $replacement, $text) ?? $text;
    }
}
