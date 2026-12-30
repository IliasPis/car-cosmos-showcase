<?php

declare(strict_types=1);

namespace PartsFinder\Tests\Search;

use PartsFinder\Search\KeyboardLayout;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class KeyboardLayoutTest extends TestCase
{
    #[Test]
    #[TestWith(['λαμπσ', 'lamps'])]
    #[TestWith(['ΛΑΜΠΣ', 'lamps'])]
    #[TestWith(['ςινδος', 'window'])]
    #[TestWith([';θιετ', 'quiet'])]
    #[TestWith(['probol;eaw', 'προβολεας'])]
    #[TestWith(['PAT;AKIA', 'πατακια'])]
    public function a_word_is_read_with_the_other_layout(string $typed, string $meant): void
    {
        self::assertSame($meant, KeyboardLayout::other($typed));
    }
}
