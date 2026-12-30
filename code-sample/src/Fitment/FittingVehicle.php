<?php

declare(strict_types=1);

namespace PartsFinder\Fitment;

/** One line of a list of compatible cars. A value of null means that the detail makes no difference. */
final readonly class FittingVehicle
{
    public function __construct(
        public string $make,
        public string $model,
        public string $generation,
        public ?int $from = null,
        public ?int $to = null,
        public ?string $body = null,
    ) {}

    /** @return bool|Detail whether the car matches, or the detail that has to be known first */
    public function matches(Vehicle $car): bool|Detail
    {
        if ([$this->make, $this->model, $this->generation] !== [$car->make, $car->model, $car->generation]) {
            return false;
        }

        // What is known can already rule the car out, before anything is asked.
        $wrongBody = $this->body !== null && $car->body !== null && $this->body !== $car->body;
        $wrongYear = $car->year !== null
            && ($car->year < ($this->from ?? $car->year) || $car->year > ($this->to ?? $car->year));

        return match (true) {
            $wrongBody, $wrongYear => false,
            $this->body !== null && $car->body === null => Detail::Body,
            ($this->from !== null || $this->to !== null) && $car->year === null => Detail::Year,
            default => true,
        };
    }
}
