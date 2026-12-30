<?php

declare(strict_types=1);

namespace PartsFinder\Fitment;

/**
 * Decides whether a product fits a car.
 *
 * "Does not fit" needs evidence: a complete list without this car. A product without
 * data needs a check. It is never called universal only because nobody has said otherwise.
 */
final class FitmentCheck
{
    /** @param list<Statement> $statements everything that is known about the product */
    public static function answer(array $statements, ?Vehicle $car): Verdict
    {
        usort($statements, static fn (Statement $a, Statement $b): int => $a->source->value <=> $b->source->value);

        foreach ($statements as $statement) {
            $verdict = self::judge($statement, $car);
            if ($verdict !== null) {
                return $verdict;
            }
        }

        return $statements === []
            ? new Verdict(Answer::NeedsCheck, 'There is no information about compatible cars.')
            : new Verdict(Answer::NeedsCheck, 'The list of compatible cars may have gaps.', $statements[0]->source);
    }

    /** Null means that this source cannot decide, so the next one is asked. */
    private static function judge(Statement $statement, ?Vehicle $car): ?Verdict
    {
        $source = $statement->source;

        if ($statement->universal) {
            return $statement->condition === null
                ? new Verdict(Answer::Universal, 'Suits every car.', $source)
                : new Verdict(Answer::UniversalWithCondition, $statement->condition, $source);
        }

        if ($car === null) {
            return new Verdict(Answer::ForSpecificCars, 'Select a car to see whether it fits.', $source);
        }

        $missing = null;
        foreach ($statement->vehicles as $vehicle) {
            $match = $vehicle->matches($car);
            if ($match === true) {
                return new Verdict(Answer::Fits, self::describe($vehicle), $source);
            }
            if ($match instanceof Detail) {
                $missing ??= $match;
            }
        }

        return match (true) {
            $missing !== null => new Verdict(Answer::NeedsCheck, "Depends on the {$missing->value}.", $source, $missing),
            $statement->complete => new Verdict(Answer::DoesNotFit, 'The complete list does not include this car.', $source),
            default => null,
        };
    }

    private static function describe(FittingVehicle $vehicle): string
    {
        $years = match (true) {
            $vehicle->from !== null && $vehicle->to !== null => " from {$vehicle->from} to {$vehicle->to}",
            $vehicle->from !== null => " from {$vehicle->from}",
            $vehicle->to !== null => " up to {$vehicle->to}",
            default => '',
        };

        return "Made for {$vehicle->make} {$vehicle->model} {$vehicle->generation}{$years}"
            .($vehicle->body === null ? '.' : ", {$vehicle->body}.");
    }
}
