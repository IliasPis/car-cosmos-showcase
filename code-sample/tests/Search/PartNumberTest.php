<?php

declare(strict_types=1);

namespace PartsFinder\Tests\Search;

use PartsFinder\Search\PartNumber;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PartNumberTest extends TestCase
{
    #[Test]
    #[TestWith(['nv4 118 620 k'])]
    #[TestWith(['NV4.118.620-K'])]
    #[TestWith(['NV4118620K'])]
    #[TestWith(['ΝV4 118 620 Κ'], 'Ν and Κ are Greek letters')]
    public function the_way_of_writing_makes_no_difference(string $text): void
    {
        self::assertTrue(PartNumber::from('NV4 118 620 K')->equals(PartNumber::from($text)));
    }

    #[Test]
    #[TestWith(['NV4 118 621 K'], 'another digit')]
    #[TestWith(['NV4 118 62 K'], 'a digit less')]
    #[TestWith(['NV4 118 620 L'], 'another letter')]
    #[TestWith(['NV4 118 620'], 'no letter')]
    #[TestWith(['NV4/118/620/K'], 'a sign that belongs to the number')]
    public function one_different_character_is_a_different_part(string $text): void
    {
        self::assertFalse(PartNumber::from('NV4 118 620 K')->equals(PartNumber::from($text)));
    }
}
