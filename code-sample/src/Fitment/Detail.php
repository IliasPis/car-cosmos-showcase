<?php

declare(strict_types=1);

namespace PartsFinder\Fitment;

/** A detail that the customer has not given yet, although the answer depends on it. */
enum Detail: string
{
    case Year = 'year of manufacture';
    case Body = 'body type';
}
