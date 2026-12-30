<?php

declare(strict_types=1);

namespace PartsFinder\Tests\Search;

use PartsFinder\Search\PhoneticKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PhoneticKeyTest extends TestCase
{
    /** @return iterable<string, array{list<string>}> */
    public static function spellings(): iterable
    {
        yield 'mats' => [['πατάκια', 'ΠΑΤΑΚΙΑ', 'Πατακια', 'patakia', 'PATAKIA']];
        yield 'battery, μπ as mp or b' => [['μπαταρία', 'ΜΠΑΤΑΡΙΑ', 'mpataria', 'bataria']];
        yield 'car, αυ as av, af, au or ay' => [['αυτοκίνητο', 'avtokinito', 'aftokinito', 'autokinito', 'aytokinhto']];
        yield 'seat, θ as th or 8' => [['κάθισμα', 'kathisma', 'ka8isma', 'KAΘIΣMA']];
        yield 'axle, ξ as ks, x or 3' => [['άξονας', 'aksonas', 'axonas', 'a3onas']];
        yield 'small mat, χ as x, h or ch' => [['χαλάκι', 'xalaki', 'halaki', 'chalaki']];
        yield 'fog, η as i or h' => [['ομίχλης', 'omixlis', 'omixlhs', 'omichlis']];
        yield 'cover, double letters' => [['κάλυμμα', 'kalymma', 'kalimma', 'kalima']];
        yield 'spare parts, ντ as nt or d' => [['ανταλλακτικά', 'antallaktika', 'adalaktika']];
        yield 'clock, a pair that is not spoken as one' => [['ρολόι', 'ΡΟΛΟΙ', 'roloi']];
        yield 'an accent in Latin letters' => [['Cañón', 'canon', 'CANON']];
    }

    /** @param list<string> $spellings */
    #[Test]
    #[DataProvider('spellings')]
    public function every_spelling_has_the_same_key(array $spellings): void
    {
        $keys = array_map(PhoneticKey::of(...), $spellings);

        self::assertCount(1, array_unique($keys), implode(', ', $keys));
    }

    /** @return iterable<string, array{string, string}> */
    public static function differentWords(): iterable
    {
        yield 'one letter' => ['πατάκια', 'παπάκια'];
        yield 'one vowel' => ['λάδι', 'λάδα'];
        yield 'sizes with a zero more' => ['30', '300'];
        yield 'a digit is no letter at the beginning' => ['8mm', 'thmm'];
        yield 'a digit is no letter at the end' => ['a3', 'ax'];
    }

    #[Test]
    #[DataProvider('differentWords')]
    public function different_words_have_different_keys(string $one, string $other): void
    {
        self::assertNotSame(PhoneticKey::of($one), PhoneticKey::of($other));
    }
}
