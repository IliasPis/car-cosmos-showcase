<?php

declare(strict_types=1);

namespace PartsFinder\Fitment;

/** Where a statement comes from. The most reliable source stands first. */
enum Source: int
{
    /** Checked and corrected by the shop */
    case Shop = 1;

    /** A list of compatible cars in the data of the supplier */
    case Supplier = 2;

    /** Cars that are named in the title of the product */
    case Title = 3;
}
