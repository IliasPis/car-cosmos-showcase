<?php

declare(strict_types=1);

namespace PartsFinder\Search;

use PartsFinder\Filters\BitSet;

/**
 * Finds products by words, in any spelling, or by an exact part number.
 */
final readonly class ProductSearch
{
    /**
     * @param  int  $size  number of products in the catalogue
     * @param  array<int|string, BitSet>  $words  phonetic key => products that contain the word, sorted by key
     * @param  list<string>  $keys  the keys of $words in the same order
     * @param  array<int|string, int>  $numbers  part number => position of the product
     */
    private function __construct(
        private int $size,
        private array $words,
        private array $keys,
        private array $numbers,
    ) {}

    /** @param list<array{name: string, number: string}> $products */
    public static function index(array $products): self
    {
        $positions = [];
        $numbers = [];

        foreach ($products as $position => $product) {
            foreach (self::split($product['name']) as $word) {
                $positions[PhoneticKey::of($word)][$position] = $position;
            }
            $numbers[PartNumber::from($product['number'])->value] = $position;
        }

        ksort($positions, SORT_STRING);
        $size = count($products);

        return new self(
            $size,
            array_map(static fn (array $found): BitSet => BitSet::of($size, $found), $positions),
            array_map(strval(...), array_keys($positions)),
            $numbers,
        );
    }

    /** The products that match every word of the query. */
    public function find(string $query): BitSet
    {
        $position = $this->numbers[PartNumber::from($query)->value] ?? null;
        if ($position !== null) {
            return BitSet::of($this->size, [$position]);
        }

        $words = self::split($query);
        if ($words === []) {
            return BitSet::of($this->size, []);
        }

        $found = BitSet::full($this->size);
        foreach ($words as $word) {
            $found = $found->and($this->withWord($word));
        }

        return $found;
    }

    private function withWord(string $word): BitSet
    {
        foreach (Readings::of($word) as $key) {
            $found = $this->startingWith($key);
            if (count($found) > 0) {
                return $found;
            }
        }

        return BitSet::of($this->size, []);
    }

    /** All keys with the same beginning stand next to each other, so one binary search finds the first of them. */
    private function startingWith(string $beginning): BitSet
    {
        $low = 0;
        $high = count($this->keys);
        while ($low < $high) {
            $middle = intdiv($low + $high, 2);
            if (strcmp($this->keys[$middle], $beginning) < 0) {
                $low = $middle + 1;
            } else {
                $high = $middle;
            }
        }

        $found = BitSet::of($this->size, []);
        for ($i = $low; $i < count($this->keys) && str_starts_with($this->keys[$i], $beginning); $i++) {
            $found = $found->or($this->words[$this->keys[$i]]);
        }

        return $found;
    }

    /**
     * The semicolon and the colon stay inside a word, because they can be a Greek accent
     * that was typed with the Latin keyboard: "pat;akia".
     *
     * @return list<string>
     */
    private static function split(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{M}\p{N};:]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        return $words === false ? [] : $words;
    }
}
