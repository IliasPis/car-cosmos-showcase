<?php

declare(strict_types=1);

namespace PartsFinder\Search;

/**
 * Reads a word as if the other keyboard layout had been active while it was typed:
 * "λαμπσ" was meant to be "lamps", and "probol;eaw" was meant to be "προβολέας".
 */
final class KeyboardLayout
{
    private const array GREEK = [
        'a' => 'α', 'b' => 'β', 'c' => 'ψ', 'd' => 'δ', 'e' => 'ε', 'f' => 'φ', 'g' => 'γ', 'h' => 'η',
        'i' => 'ι', 'j' => 'ξ', 'k' => 'κ', 'l' => 'λ', 'm' => 'μ', 'n' => 'ν', 'o' => 'ο', 'p' => 'π',
        'q' => ';', 'r' => 'ρ', 's' => 'σ', 't' => 'τ', 'u' => 'θ', 'v' => 'ω', 'w' => 'ς', 'x' => 'χ',
        'y' => 'υ', 'z' => 'ζ',
    ];

    /** The keys that put an accent or a diaeresis on the next Greek letter. */
    private const array DEAD_KEYS = [';' => '', ':' => ''];

    public static function other(string $word): string
    {
        if (preg_match('/\p{Greek}/u', $word) === 1) {
            // A capital Σ comes from the key "S". In lower case it could turn into ς, which is the key "W".
            return strtr(mb_strtolower(str_replace('Σ', 'σ', $word)), array_flip(self::GREEK));
        }

        return strtr(strtolower($word), [...self::GREEK, ...self::DEAD_KEYS]);
    }
}
