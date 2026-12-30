<?php

declare(strict_types=1);

namespace PartsFinder\Tests\Filters;

use OutOfRangeException;
use PartsFinder\Filters\BitSet;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class BitSetTest extends TestCase
{
    #[Test]
    #[TestWith([1])]
    #[TestWith([7])]
    #[TestWith([8])]
    #[TestWith([9])]
    #[TestWith([1000])]
    public function it_gives_the_same_results_as_sets_of_numbers(int $size): void
    {
        $random = new Randomizer(new Mt19937($size));

        for ($run = 0; $run < 50; $run++) {
            $one = self::pick($random, $size);
            $other = self::pick($random, $size);
            $a = BitSet::of($size, $one);
            $b = BitSet::of($size, $other);

            self::assertSame($one, iterator_to_array($a, false));
            self::assertCount(count($one), $a);
            self::assertSame(
                array_values(array_intersect($one, $other)),
                iterator_to_array($a->and($b), false),
            );

            $either = array_values(array_unique([...$one, ...$other]));
            sort($either);
            self::assertSame($either, iterator_to_array($a->or($b), false));
        }
    }

    #[Test]
    #[TestWith([0])]
    #[TestWith([8])]
    #[TestWith([13])]
    public function a_full_set_has_no_products_beyond_the_catalogue(int $size): void
    {
        $full = BitSet::full($size);

        self::assertCount($size, $full);
        self::assertFalse($full->has($size));
    }

    #[Test]
    public function a_position_outside_the_catalogue_is_an_error(): void
    {
        $this->expectException(OutOfRangeException::class);

        BitSet::of(8, [8]);
    }

    /** @return list<int> */
    private static function pick(Randomizer $random, int $size): array
    {
        return array_values(array_filter(
            range(0, $size - 1),
            static fn (): bool => $random->getInt(0, 2) === 0,
        ));
    }
}
