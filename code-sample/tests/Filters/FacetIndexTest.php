<?php

declare(strict_types=1);

namespace PartsFinder\Tests\Filters;

use PartsFinder\Filters\BitSet;
use PartsFinder\Filters\FacetIndex;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class FacetIndexTest extends TestCase
{
    private const array OPTIONS = [
        'type' => ['mat', 'cover', 'lamp'],
        'colour' => ['black', 'grey', 'red', 'blue'],
        'use' => ['summer', 'winter', 'travel'],
    ];

    /** Compares the sets with a plain loop over all products, for 300 random choices. */
    #[Test]
    public function the_number_beside_an_option_is_the_length_of_the_list_behind_it(): void
    {
        $random = new Randomizer(new Mt19937(2026));
        $products = self::catalogue($random, 400);
        $index = FacetIndex::build($products, array_keys(self::OPTIONS));

        for ($run = 0; $run < 300; $run++) {
            $chosen = array_map(static fn (array $options): array => self::some($random, $options), self::OPTIONS);
            $counts = $index->counts($chosen);

            self::assertSame(self::slowly($products, $chosen), iterator_to_array($index->products($chosen), false));

            foreach (self::OPTIONS as $filter => $options) {
                foreach ($options as $option) {
                    $list = self::slowly($products, [...$chosen, $filter => [$option]]);
                    self::assertSame(count($list), $counts[$filter][$option], "{$filter}: {$option}");
                }
            }
        }
    }

    #[Test]
    public function the_other_options_of_a_chosen_filter_stay_available(): void
    {
        $index = FacetIndex::build([['colour' => 'black'], ['colour' => 'grey'], ['colour' => 'grey']], ['colour']);

        self::assertSame(['black' => 1, 'grey' => 2], $index->counts(['colour' => ['black']])['colour']);
        self::assertCount(3, $index->products(['colour' => ['black', 'grey']]));
    }

    #[Test]
    public function a_search_result_limits_the_list_and_the_numbers(): void
    {
        $index = FacetIndex::build([['colour' => 'black'], ['colour' => 'grey'], ['colour' => 'grey']], ['colour']);
        $found = BitSet::of(3, [0, 1]);

        self::assertCount(2, $index->products([], $found));
        self::assertSame(['black' => 1, 'grey' => 1], $index->counts([], $found)['colour']);
    }

    #[Test]
    public function a_filter_can_be_calculated_elsewhere(): void
    {
        $index = FacetIndex::build([['colour' => 'black'], ['colour' => 'grey'], ['colour' => 'grey']], ['colour'])
            ->with('fit', ['fits' => BitSet::of(3, [2])]);

        self::assertSame(['black' => 0, 'grey' => 1], $index->counts(['fit' => ['fits']])['colour']);
    }

    #[Test]
    public function an_unknown_option_matches_no_product(): void
    {
        $index = FacetIndex::build([['colour' => 'black']], ['colour']);

        self::assertCount(0, $index->products(['colour' => ['green']]));
        self::assertCount(0, $index->products(['size' => ['large']]));
    }

    /** @return list<array<string, string|list<string>>> */
    private static function catalogue(Randomizer $random, int $size): array
    {
        $products = [];
        for ($i = 0; $i < $size; $i++) {
            $products[] = [
                'type' => self::OPTIONS['type'][$random->getInt(0, 2)],
                'colour' => self::OPTIONS['colour'][$random->getInt(0, 3)],
                // A product can have several values, or none.
                'use' => self::some($random, self::OPTIONS['use']),
            ];
        }

        return $products;
    }

    /**
     * @param  list<string>  $options
     * @return list<string>
     */
    private static function some(Randomizer $random, array $options): array
    {
        return array_values(array_filter($options, static fn (): bool => $random->getInt(0, 2) === 0));
    }

    /**
     * @param  list<array<string, string|list<string>>>  $products
     * @param  array<string, list<string>>  $chosen
     * @return list<int>
     */
    private static function slowly(array $products, array $chosen): array
    {
        $found = [];
        foreach ($products as $position => $product) {
            foreach ($chosen as $filter => $options) {
                if ($options !== [] && array_intersect((array) $product[$filter], $options) === []) {
                    continue 2;
                }
            }
            $found[] = $position;
        }

        return $found;
    }
}
