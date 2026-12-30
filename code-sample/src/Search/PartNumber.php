<?php

declare(strict_types=1);

namespace PartsFinder\Search;

/**
 * A part number in the form in which two of them are compared.
 *
 * Spaces, dots and dashes do not count, and neither does the alphabet of letters
 * that look the same: a Greek "Β" and a Latin "B" are one key apart on the keyboard.
 * Nothing else is forgiven, because a part number that differs by one character
 * is a different part.
 */
final readonly class PartNumber
{
    private const array LOOK_ALIKES = [
        'Α' => 'A', 'Β' => 'B', 'Ε' => 'E', 'Ζ' => 'Z', 'Η' => 'H', 'Ι' => 'I', 'Κ' => 'K',
        'Μ' => 'M', 'Ν' => 'N', 'Ο' => 'O', 'Ρ' => 'P', 'Τ' => 'T', 'Υ' => 'Y', 'Χ' => 'X',
    ];

    private function __construct(public string $value) {}

    public static function from(string $text): self
    {
        $value = preg_replace('/[\s.\-]+/u', '', mb_strtoupper($text)) ?? $text;

        return new self(strtr($value, self::LOOK_ALIKES));
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
