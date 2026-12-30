<?php

declare(strict_types=1);

namespace PartsFinder\Search;

use Normalizer;

/**
 * Turns a word into a key that is the same for every way of writing it:
 * "πατάκια", "ΠΑΤΑΚΙΑ" and "patakia" all become "patakia".
 *
 * The key is not a transcription. "ρολόι" becomes "roli", which nobody says,
 * but "ΡΟΛΟΙ" and "roloi" become "roli" as well, and only equality counts.
 */
final class PhoneticKey
{
    /**
     * strtr() tries the longest entry first and never changes a replaced part
     * again, so the pairs need no rules of their own.
     */
    private const array SOUNDS = [
        // Pairs of Greek letters
        'αι' => 'e', 'ει' => 'i', 'οι' => 'i', 'υι' => 'i', 'ου' => 'u', 'αυ' => 'av', 'ευ' => 'ev',
        'μπ' => 'v', 'ντ' => 'd', 'γκ' => 'g', 'γγ' => 'g', 'κσ' => 'x',

        // Greek letters. β and μπ share a sound here, because "b" stands for both in Greeklish.
        // ξ and χ share one as well, because "x" stands for both.
        'α' => 'a', 'β' => 'v', 'γ' => 'g', 'δ' => 'd', 'ε' => 'e', 'ζ' => 'z', 'η' => 'i', 'θ' => 'th',
        'ι' => 'i', 'κ' => 'k', 'λ' => 'l', 'μ' => 'm', 'ν' => 'n', 'ξ' => 'x', 'ο' => 'o', 'π' => 'p',
        'ρ' => 'r', 'σ' => 's', 'ς' => 's', 'τ' => 't', 'υ' => 'i', 'φ' => 'f', 'χ' => 'x', 'ψ' => 'ps',
        'ω' => 'o',

        // The same sounds in Latin letters. Letters that are not listed stay as they are.
        'ai' => 'e', 'ei' => 'i', 'oi' => 'i', 'yi' => 'i', 'ou' => 'u', 'au' => 'av', 'ay' => 'av',
        'eu' => 'ev', 'ey' => 'ev', 'mp' => 'v', 'nt' => 'd', 'dh' => 'd', 'gk' => 'g', 'gh' => 'g',
        'ks' => 'x', 'ch' => 'x', 'kh' => 'x', 'ph' => 'f', 'dz' => 'tz', 'j' => 'tz', 'b' => 'v',
        'c' => 'k', 'q' => 'k', 'w' => 'o', 'y' => 'i',
    ];

    public static function of(string $word): string
    {
        $word = self::plain($word);

        // Digits that stand for Greek letters, but only inside a word: "ka8isma", not "8mm".
        $word = self::replace('/(?<=[a-z])8(?=[a-z])/', 'th', $word);
        $word = self::replace('/(?<=[a-z])3(?=[a-z])/', 'x', $word);

        // "h" is χ in front of a vowel ("halaki") and η everywhere else ("mhxanh").
        $word = self::replace('/(?<![cdgkpt])h(?=[aeiouwy])/', 'x', $word);
        $word = self::replace('/(?<![cdgkpt])h/', 'i', $word);

        $key = strtr($word, self::SOUNDS);

        // "αυτοκίνητο" is written with av and spoken with af, and Greeklish has both.
        $key = self::replace('/v(?=[fkpstx])/', 'f', $key);

        // Greeklish rarely keeps double letters. Digits stay: "300" and "30" are different sizes.
        return self::replace('/([a-z])\1+/', '$1', $key);
    }

    /** Lower case without accents. Works for "Ώ", "ΐ" and "ë" alike. */
    private static function plain(string $word): string
    {
        $decomposed = Normalizer::normalize($word, Normalizer::FORM_D);

        return mb_strtolower(self::replace('/\p{Mn}+/u', '', $decomposed === false ? $word : $decomposed));
    }

    private static function replace(string $pattern, string $replacement, string $text): string
    {
        return preg_replace($pattern, $replacement, $text) ?? $text;
    }
}
