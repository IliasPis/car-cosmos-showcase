<?php

declare(strict_types=1);

namespace PartsFinder\Filters;

/**
 * The filters of a product list, with the number of products beside each option.
 *
 * Two options of the same filter mean "or", two different filters mean "and".
 * The list and all the numbers come from the same sets, so they always agree.
 */
final readonly class FacetIndex
{
    /** @param array<string, array<string, BitSet>> $filters filter => option => products */
    private function __construct(private int $size, private array $filters) {}

    /**
     * @param  list<array<string, string|list<string>>>  $products
     * @param  list<string>  $filters  the properties that become a filter
     */
    public static function build(array $products, array $filters): self
    {
        $positions = [];
        foreach ($products as $position => $product) {
            foreach ($filters as $filter) {
                foreach ((array) ($product[$filter] ?? []) as $option) {
                    $positions[$filter][$option][] = $position;
                }
            }
        }

        $size = count($products);
        $sets = [];
        foreach ($filters as $filter) {
            foreach ($positions[$filter] ?? [] as $option => $found) {
                $sets[$filter][(string) $option] = BitSet::of($size, $found);
            }
        }

        return new self($size, $sets);
    }

    /**
     * Adds a filter whose options are calculated elsewhere, for example whether a product fits the chosen car.
     *
     * @param  array<string, BitSet>  $options
     */
    public function with(string $filter, array $options): self
    {
        return new self($this->size, [...$this->filters, $filter => $options]);
    }

    /**
     * @param  array<string, list<string>>  $chosen  filter => chosen options
     * @param  ?BitSet  $within  only these products, for example the result of a search
     */
    public function products(array $chosen, ?BitSet $within = null): BitSet
    {
        $result = $within ?? BitSet::full($this->size);
        foreach ($chosen as $filter => $options) {
            if ($options !== []) {
                $result = $result->and($this->anyOf($filter, $options));
            }
        }

        return $result;
    }

    /**
     * How many products the customer would see after choosing an option.
     *
     * The other options of the same filter are left out of the calculation. "Black" would
     * otherwise show 0 products as soon as "Grey" is chosen, although both can be combined.
     *
     * @param  array<string, list<string>>  $chosen
     * @return array<string, array<string, int>>
     */
    public function counts(array $chosen, ?BitSet $within = null): array
    {
        $counts = [];
        foreach ($this->filters as $filter => $options) {
            $rest = $this->products(array_diff_key($chosen, [$filter => true]), $within);
            $counts[$filter] = array_map(static fn (BitSet $option): int => count($rest->and($option)), $options);
        }

        return $counts;
    }

    /** @param list<string> $options */
    private function anyOf(string $filter, array $options): BitSet
    {
        $result = BitSet::of($this->size, []);
        foreach ($options as $option) {
            $result = $result->or($this->filters[$filter][$option] ?? BitSet::of($this->size, []));
        }

        return $result;
    }
}
