<?php

declare(strict_types=1);

namespace PartsFinder\Fitment;

/** An answer that can always say where it comes from. */
final readonly class Verdict
{
    public function __construct(
        public Answer $answer,
        public string $reason,
        public ?Source $source = null,
        public ?Detail $ask = null,
    ) {}
}
