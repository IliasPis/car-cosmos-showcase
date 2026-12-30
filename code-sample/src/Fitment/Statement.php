<?php

declare(strict_types=1);

namespace PartsFinder\Fitment;

/** What one source says about a product: it suits every car, or it suits the cars of a list. */
final readonly class Statement
{
    /** @param list<FittingVehicle> $vehicles */
    private function __construct(
        public Source $source,
        public array $vehicles,
        public bool $complete,
        public bool $universal,
        public ?string $condition,
    ) {}

    /**
     * @param  list<FittingVehicle>  $vehicles
     * @param  bool  $complete  true only if a car that is missing from the list certainly does not fit
     */
    public static function fits(Source $source, array $vehicles, bool $complete): self
    {
        return new self($source, $vehicles, $complete, universal: false, condition: null);
    }

    /** @param ?string $condition something that the customer has to check, for example "for 12 V sockets" */
    public static function universal(Source $source, ?string $condition = null): self
    {
        return new self($source, [], complete: true, universal: true, condition: $condition);
    }
}
