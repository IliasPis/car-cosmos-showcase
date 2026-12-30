# Code sample: finding the right car part

A small PHP library for three questions of a large parts catalogue. **What did the customer mean?** **How many products are left after a filter?** **Does this part fit my car?** It has 73 tests and no dependencies apart from two standard extensions of PHP.

> [!NOTE]
> This code was written for this repository in December 2026. It is not part of Car Cosmos and contains no code or data from the shop. The makes, models, products and part numbers are invented.

## What it shows

| Topic | Code | Tests |
|---|---|---|
| One key for every spelling of a word, in Greek, in Greeklish and with the wrong keyboard layout | [`PhoneticKey`](src/Search/PhoneticKey.php), [`Readings`](src/Search/Readings.php), [`KeyboardLayout`](src/Search/KeyboardLayout.php) | [`PhoneticKeyTest`](tests/Search/PhoneticKeyTest.php), [`KeyboardLayoutTest`](tests/Search/KeyboardLayoutTest.php) |
| Part numbers without approximate matches | [`PartNumber`](src/Search/PartNumber.php) | [`PartNumberTest`](tests/Search/PartNumberTest.php) |
| Search by the beginning of each word | [`ProductSearch`](src/Search/ProductSearch.php) | [`ProductSearchTest`](tests/Search/ProductSearchTest.php) |
| Filters with one bit for each product | [`BitSet`](src/Filters/BitSet.php), [`FacetIndex`](src/Filters/FacetIndex.php) | [`BitSetTest`](tests/Filters/BitSetTest.php), [`FacetIndexTest`](tests/Filters/FacetIndexTest.php) |
| Six possible answers about compatibility, each with its reason and its source | [`FitmentCheck`](src/Fitment/FitmentCheck.php), [`Statement`](src/Fitment/Statement.php) | [`FitmentCheckTest`](tests/Fitment/FitmentCheckTest.php) |

## How it works

```mermaid
flowchart LR
    query["Query<br>patakia maura"] --> readings["Readings<br>as typed, u as υ, h as χ,<br>other keyboard"]
    readings --> search["ProductSearch<br>one set for each word"]
    car["Selected car"] --> check["FitmentCheck<br>answer, reason, source"]
    search -->|"set of products"| filters["FacetIndex<br>list and numbers"]
    check -->|"set of products<br>for each answer"| filters
```

1. **Every word becomes a key.** `πατάκια`, `ΠΑΤΑΚΙΑ` and `patakia` share the key `patakia`. The catalogue stores one key for each word. Only the query is read in several ways, and a later reading is used only if the earlier ones find nothing.
2. **Every result is a set of bits.** A word, a filter option and a compatibility answer each have one bit for every product. To combine them, PHP applies a single `&` or `|` to two strings, without a loop and without a new query.
3. **The numbers and the list have the same source.** The number beside an option is the size of the set that the customer would see after choosing it. A test compares 300 random choices with a plain loop over all products.
4. **An answer needs evidence.** The sources are asked in the order of their reliability: a correction of the shop, the list of the supplier, the title of the product.

## Decisions

- **A key is not a transcription.** `ρολόι` becomes `roli`, which nobody says. `ΡΟΛΟΙ` and `roloi` become `roli` as well, and only equality counts. For the same reason ξ and χ share a sound, because Greeklish writes `x` for both. A few more results are better than an empty page.
- **Part numbers are the exception.** Spaces, dots, dashes and the alphabet of letters that look alike are ignored, and nothing else. A number that differs by one character belongs to a different part, so it finds nothing.
- **"Does not fit" is a strong statement.** It needs a complete list without the car. Missing data leads to "needs a check", never to "universal".
- **A question only when it matters.** If the answer depends on the body type or the year, the verdict names the missing detail. If the year alone rules the car out, nothing is asked.
- **Limits.** The index lives in memory. A shop would store the keys and the sets and renew them after every import. A word that ends in the middle of a sound is not recognised until the next letter: `πα` does not find `παιδικό`, `παι` does.

## Run it

```bash
cd code-sample
composer install
composer test
composer demo
```

You need PHP 8.4 or newer with `intl` and `mbstring`. `composer analyse` runs PHPStan at its strictest level, and `composer style` checks the code style.

<details>
<summary>Output of the demo</summary>

```text
1. Search

   πατάκια μαύρα     Πατάκια δαπέδου, μαύρα
   ΜΑΥΡΑ ΠΑΤΑΚΙΑ     Πατάκια δαπέδου, μαύρα
   patakia maura     Πατάκια δαπέδου, μαύρα
   pat;akia ma;yra   Πατάκια δαπέδου, μαύρα
   ka8isma           Κάλυμμα καθίσματος, μαύρο
   λεδ λαμπσ         LED lamps, 2 pieces
   nv4.118.621-k     Πατάκια δαπέδου, γκρι
   NV4 118 622 K     nothing

2. Does it fit a Nordvik Fjell II?

   Floor mats     fits                        Made for Nordvik Fjell II from 2017 to 2021.
   Boot liner     needs a check               Depends on the body type.
   Roof bars      does not fit                The complete list does not include this car.
   Seat covers    needs a check               The list of compatible cars may have gaps.
   Phone charger  universal, with a condition For 12 V sockets.
   Air freshener  needs a check               There is no information about compatible cars.

3. Filters over 60,000 products

   chosen: mats, black or grey, fits the car
   products in the list: 276
   colour:   beige 122, blue 141, transparent 149, red 147, grey 135, black 141
   material: textile 50, leather 58, plastic 65, rubber 60, metal 43
   the list and all 22 numbers took 0.8 ms
```

</details>

## Licence

Copyright © 2026 Ilias Pisanos. The code is published so that it can be read and tried. See [LICENSE](LICENSE) for what that includes.
