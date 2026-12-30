<?php

declare(strict_types=1);

namespace PartsFinder\Fitment;

enum Answer: string
{
    case Fits = 'fits';
    case DoesNotFit = 'does not fit';
    case NeedsCheck = 'needs a check';
    case Universal = 'universal';
    case UniversalWithCondition = 'universal, with a condition';

    /** The answer while no car is selected */
    case ForSpecificCars = 'for specific cars';
}
