<?php

declare(strict_types=1);

namespace PartsFinder\Filters;

use Countable;
use Generator;
use IteratorAggregate;
use OutOfRangeException;

/**
 * A set of products with one bit for each product of the catalogue.
 *
 * The bits are kept in a string. PHP applies & and | to two strings byte by byte in
 * compiled code, so a set of 60,000 products needs 7.5 KB and one operation takes microseconds.
 *
 * @implements IteratorAggregate<int, int>
 */
final readonly class BitSet implements Countable, IteratorAggregate
{
    /** One byte for each of the eight positions inside a byte */
    private const string BITS = "\x01\x02\x04\x08\x10\x20\x40\x80";

    /** The last byte of a full set, when only 1 to 7 products are left for it */
    private const string REST = "\x01\x03\x07\x0F\x1F\x3F\x7F";

    private function __construct(private string $bytes, private int $size) {}

    /** @param iterable<int> $positions */
    public static function of(int $size, iterable $positions): self
    {
        $bytes = str_repeat("\0", intdiv($size + 7, 8));
        foreach ($positions as $position) {
            if ($position < 0 || $position >= $size) {
                throw new OutOfRangeException("Position {$position} does not exist in a set of {$size}.");
            }
            $bytes[$position >> 3] = $bytes[$position >> 3] | self::BITS[$position & 7];
        }

        return new self($bytes, $size);
    }

    public static function full(int $size): self
    {
        $bytes = str_repeat("\xFF", intdiv($size, 8));

        // The unused bits of the last byte stay empty. Otherwise they would be counted as products.
        return new self($size % 8 === 0 ? $bytes : $bytes.self::REST[$size % 8 - 1], $size);
    }

    public function and(self $other): self
    {
        return new self($this->bytes & $other->bytes, $this->size);
    }

    public function or(self $other): self
    {
        return new self($this->bytes | $other->bytes, $this->size);
    }

    public function has(int $position): bool
    {
        return $position >= 0 && $position < $this->size
            && ($this->bytes[$position >> 3] & self::BITS[$position & 7]) !== "\0";
    }

    /**
     * count_chars() tells how often each byte occurs. At most 256 different bytes are left
     * to look at, no matter how large the catalogue is.
     */
    public function count(): int
    {
        /** @var array<int, positive-int> $bytes Mode 1 returns only the bytes that occur. */
        $bytes = count_chars($this->bytes, 1);

        $total = 0;
        foreach ($bytes as $byte => $times) {
            $total += substr_count(decbin($byte), '1') * $times;
        }

        return $total;
    }

    /** @return Generator<int, int> the positions in ascending order */
    public function getIterator(): Generator
    {
        foreach (str_split($this->bytes) as $index => $byte) {
            for ($bits = ord($byte), $bit = 0; $bits !== 0; $bits >>= 1, $bit++) {
                if (($bits & 1) === 1) {
                    yield ($index << 3) + $bit;
                }
            }
        }
    }
}
