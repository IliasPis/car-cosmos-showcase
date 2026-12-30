<?php

declare(strict_types=1);

namespace PartsFinder\Tests\Search;

use PartsFinder\Search\ProductSearch;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class ProductSearchTest extends TestCase
{
    private const array NAMES = [
        'NV4 118 620 K' => 'Πατάκια δαπέδου, μαύρα',
        'NV4 118 621 K' => 'Πατάκια δαπέδου, γκρι',
        'LM 7 1255' => 'Λάμπα προβολέα H7, 12V',
        'CV 300 10' => 'Κάλυμμα καθίσματος, μαύρο',
        'KB 100 01' => 'Αρωματικό Kubo',
        'KB 100 02' => 'Κύβος αποθήκευσης',
        'WL 500 12' => 'LED lamps, 2 pieces',
        'FG 200 05' => 'Προβολέας ομίχλης',
    ];

    #[Test]
    #[TestWith(['πατάκια μαύρα'])]
    #[TestWith(['ΜΑΥΡΑ ΠΑΤΑΚΙΑ'])]
    #[TestWith(['patakia mavra'])]
    #[TestWith(['patakia maura'])]
    #[TestWith(['pat;akia ma;yra'], 'Greek words, typed with the Latin keyboard')]
    #[TestWith(['πατ μαυρα'], 'the beginning of a word')]
    #[TestWith(['nv4.118.620-k'], 'the part number')]
    public function every_way_of_typing_finds_the_same_product(string $query): void
    {
        self::assertSame(['Πατάκια δαπέδου, μαύρα'], self::names($query));
    }

    #[Test]
    public function a_latin_word_can_be_typed_with_the_greek_keyboard(): void
    {
        self::assertSame(['LED lamps, 2 pieces'], self::names('λεδ λαμπσ'));
    }

    #[Test]
    #[TestWith(['kalumma', 'Κάλυμμα καθίσματος, μαύρο'], 'u as υ')]
    #[TestWith(['omihlis', 'Προβολέας ομίχλης'], 'h as χ in front of a consonant')]
    public function a_later_reading_is_used_when_the_first_finds_nothing(string $query, string $name): void
    {
        self::assertSame([$name], self::names($query));
    }

    #[Test]
    public function a_later_reading_is_not_used_when_the_first_finds_something(): void
    {
        self::assertSame(['Αρωματικό Kubo'], self::names('kubo'));
        self::assertSame(['Κύβος αποθήκευσης'], self::names('kubos'));
    }

    #[Test]
    public function a_part_number_that_differs_by_one_character_finds_nothing(): void
    {
        self::assertSame(['Πατάκια δαπέδου, γκρι'], self::names('NV4118621K'));
        self::assertSame([], self::names('NV4118622K'));
    }

    #[Test]
    public function every_word_has_to_match(): void
    {
        self::assertSame([], self::names('πατάκια κόκκινα'));
    }

    #[Test]
    #[TestWith([''])]
    #[TestWith([' - '])]
    public function an_empty_query_finds_nothing(string $query): void
    {
        self::assertSame([], self::names($query));
    }

    /** @return list<string> */
    private static function names(string $query): array
    {
        $products = array_map(
            static fn (string $number, string $name): array => ['name' => $name, 'number' => $number],
            array_keys(self::NAMES),
            array_values(self::NAMES),
        );

        $names = [];
        foreach (ProductSearch::index($products)->find($query) as $position) {
            $names[] = $products[$position]['name'];
        }

        return $names;
    }
}
