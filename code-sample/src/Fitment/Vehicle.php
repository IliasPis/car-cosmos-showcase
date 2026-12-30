<?php

declare(strict_types=1);

namespace PartsFinder\Fitment;

/** The car of the customer. Year and body are optional, because most products do not need them. */
final readonly class Vehicle
{
    public function __construct(
        public string $make,
        public string $model,
        public string $generation,
        public ?int $year = null,
        public ?string $body = null,
    ) {}
}
