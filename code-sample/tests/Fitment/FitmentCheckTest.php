<?php

declare(strict_types=1);

namespace PartsFinder\Tests\Fitment;

use PartsFinder\Fitment\Answer;
use PartsFinder\Fitment\Detail;
use PartsFinder\Fitment\FitmentCheck;
use PartsFinder\Fitment\FittingVehicle;
use PartsFinder\Fitment\Source;
use PartsFinder\Fitment\Statement;
use PartsFinder\Fitment\Vehicle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FitmentCheckTest extends TestCase
{
    /** @return iterable<string, array{list<Statement>, ?Vehicle, Answer, ?Source}> */
    public static function cases(): iterable
    {
        $car = new Vehicle('Nordvik', 'Fjell', 'II', 2019, 'hatchback');
        $thisCar = new FittingVehicle('Nordvik', 'Fjell', 'II');
        $otherCar = new FittingVehicle('Nordvik', 'Fjell', 'III');

        yield 'the car is on the list' => [
            [Statement::fits(Source::Supplier, [$otherCar, $thisCar], complete: false)],
            $car, Answer::Fits, Source::Supplier,
        ];
        yield 'a complete list without the car' => [
            [Statement::fits(Source::Supplier, [$otherCar], complete: true)],
            $car, Answer::DoesNotFit, Source::Supplier,
        ];
        yield 'a list that may have gaps, without the car' => [
            [Statement::fits(Source::Supplier, [$otherCar], complete: false)],
            $car, Answer::NeedsCheck, Source::Supplier,
        ];
        yield 'the title decides when the list cannot' => [
            [
                Statement::fits(Source::Title, [$thisCar], complete: true),
                Statement::fits(Source::Supplier, [$otherCar], complete: false),
            ],
            $car, Answer::Fits, Source::Title,
        ];
        yield 'the list prevails over the title' => [
            [
                Statement::fits(Source::Title, [$thisCar], complete: true),
                Statement::fits(Source::Supplier, [$otherCar], complete: true),
            ],
            $car, Answer::DoesNotFit, Source::Supplier,
        ];
        yield 'a correction of the shop prevails over everything' => [
            [
                Statement::fits(Source::Supplier, [$otherCar], complete: true),
                Statement::fits(Source::Shop, [$thisCar], complete: true),
            ],
            $car, Answer::Fits, Source::Shop,
        ];
        yield 'for every car' => [
            [Statement::universal(Source::Supplier)],
            $car, Answer::Universal, Source::Supplier,
        ];
        yield 'for every car, but not without a condition' => [
            [Statement::universal(Source::Supplier, 'For 12 V sockets.')],
            $car, Answer::UniversalWithCondition, Source::Supplier,
        ];
        yield 'nothing is known, so it is not called universal' => [
            [], $car, Answer::NeedsCheck, null,
        ];
        yield 'no car is selected' => [
            [Statement::fits(Source::Supplier, [$thisCar], complete: true)],
            null, Answer::ForSpecificCars, Source::Supplier,
        ];
        yield 'no car is needed' => [
            [Statement::universal(Source::Shop)],
            null, Answer::Universal, Source::Shop,
        ];
    }

    /** @param list<Statement> $statements */
    #[Test]
    #[DataProvider('cases')]
    public function the_answer_follows_from_the_evidence(array $statements, ?Vehicle $car, Answer $answer, ?Source $source): void
    {
        $verdict = FitmentCheck::answer($statements, $car);

        self::assertSame($answer, $verdict->answer);
        self::assertSame($source, $verdict->source);
        self::assertNotSame('', $verdict->reason);
    }

    #[Test]
    public function a_detail_is_asked_only_when_the_answer_depends_on_it(): void
    {
        $statements = [Statement::fits(Source::Supplier, [
            new FittingVehicle('Nordvik', 'Fjell', 'II', from: 2017, to: 2021, body: 'estate'),
        ], complete: true)];

        $unknown = FitmentCheck::answer($statements, new Vehicle('Nordvik', 'Fjell', 'II'));
        self::assertSame([Answer::NeedsCheck, Detail::Body], [$unknown->answer, $unknown->ask]);

        $estate = FitmentCheck::answer($statements, new Vehicle('Nordvik', 'Fjell', 'II', body: 'estate'));
        self::assertSame([Answer::NeedsCheck, Detail::Year], [$estate->answer, $estate->ask]);

        // The year alone is enough to say no, so the body is not asked.
        foreach ([2016, 2022] as $year) {
            $other = FitmentCheck::answer($statements, new Vehicle('Nordvik', 'Fjell', 'II', $year));
            self::assertSame([Answer::DoesNotFit, null], [$other->answer, $other->ask]);
        }
    }

    #[Test]
    public function a_line_without_details_answers_before_a_line_that_needs_one(): void
    {
        $statements = [Statement::fits(Source::Supplier, [
            new FittingVehicle('Nordvik', 'Fjell', 'II', body: 'estate'),
            new FittingVehicle('Nordvik', 'Fjell', 'II'),
        ], complete: true)];

        self::assertSame(
            Answer::Fits,
            FitmentCheck::answer($statements, new Vehicle('Nordvik', 'Fjell', 'II'))->answer,
        );
    }
}
