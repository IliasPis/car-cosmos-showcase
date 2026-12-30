# Car Cosmos

**An online shop for car parts and accessories that checks whether each product fits the customer's car, built on WooCommerce with PHP and JavaScript.** The catalogue has more than 60,000 products. I designed and developed the shop, from its architecture to the interface that customers use.

<p align="center">
  <img src="docs/images/home.webp" width="100%" alt="Homepage of Car Cosmos in Greek. Under the question What do you drive, a Volkswagen Golf 7 is selected, and a button leads to the products for this car">
</p>

**[Open the case study on iliaspisanos.com](https://iliaspisanos.com/projects/car-cosmos/)**, with a recording and an interactive preview

[Functions](#functions) · [My contribution](#my-contribution) · [Architecture](#architecture) · [Code sample in PHP](#code-sample)

<table>
  <tr><th align="left" scope="row">Role</th><td>Full Stack Developer &amp; Technical Lead</td></tr>
  <tr><th align="left" scope="row">Year</th><td>2026</td></tr>
  <tr><th align="left" scope="row">Client</th><td>Car Cosmos, car accessories shop</td></tr>
  <tr><th align="left" scope="row">Built with</th><td>PHP, WordPress, WooCommerce, JavaScript, CSS, SQL, XML, Playwright</td></tr>
  <tr><th align="left" scope="row">Status</th><td><b>In development</b>, not open to the public yet</td></tr>
</table>

> [!NOTE]
> This repository is a case study with a separate [code sample in PHP](code-sample). The source code of the shop is not included, because the shop is developed for a client. The code in `code-sample` was written for this repository, is not part of the shop and contains no code from it.

## The problem

A floor mat can fit one generation of a car and not the next. Customers know which car they drive, but each supplier describes compatibility in a different way, which leads to wrong orders.

Car Cosmos asks for the car once and uses the answer everywhere: on the homepage, in every list, on each product page and in the basket.

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/car-picture.webp" width="100%" alt="A dark car with round markers on its parts. The lights are selected, and their products are listed beside the car">
      <p><b>Choose the place on the car.</b> Customers who do not know the name of a part point at it and see the products.</p>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/filters.webp" width="100%" alt="A category with 5,177 floor mats and boot liners. A Volkswagen Golf 7 is selected, and each filter shows its number of products">
      <p><b>See only what fits.</b> For the selected car, one switch reduces 5,177 floor mats and boot liners to 192, universal ones included.</p>
    </td>
  </tr>
</table>

## Functions

| Function | What it offers |
|---|---|
| Vehicle selector | Make, model and generation are enough. The same window opens from every page, with 154 makes |
| My garage | Up to six saved cars, with or without an account. The selected car applies to the whole shop |
| Compatibility check | Six possible answers for every product, each with a short explanation |
| Search | Greek, Greeklish, spelling mistakes, the wrong keyboard language, part numbers and the name of a car in the same query |
| Filters | Every option shows how many products remain, and the number always matches the list |
| Shop by need | A start for customers who know what they want to do, but not which product they need |

Vehicle lookup by licence plate is implemented, but not active yet. Card payments, the production server and the automatic daily synchronisation with the suppliers are the next steps before the launch.

<p align="center">
  <img src="docs/images/phone-home.webp" width="24%" alt="Homepage on a phone, with the three questions about make, model and generation">
  <img src="docs/images/phone-list.webp" width="24%" alt="Floor mats on a phone. One question about the body type of the Golf 7 appears above the list">
  <img src="docs/images/phone-product.webp" width="24%" alt="Product page of a set of floor mats on a phone">
  <img src="docs/images/phone-garage.webp" width="24%" alt="My garage on a phone, with a saved Volkswagen Golf 7">
</p>

## My contribution

I led the project technically, approved each stage and chose the final design from four working versions of the homepage.

| Part of the shop | What I developed | Technical implementation |
|---|---|---|
| Architecture | Separate data for cars, products and suppliers | WooCommerce keeps the products, the basket and the orders. Cars, compatibility and part numbers have their own tables |
| Compatibility engine | The engine and its rules: which source prevails and when a product needs a check | One engine supplies the product card, the filter and the product page, so the answer is the same everywhere |
| Search | A search that accepts everyday words | A phonetic key for every word of the catalogue and of the query. Part numbers are compared exactly |
| Filters | The count beside every option | A bit set for every value of every filter, combined with a single AND operation |
| Supplier data | One common structure for different catalogues | Every file is checked, damaged files are rejected and manual corrections are preserved |
| Interface | The pages that customers see, on every screen size | A custom interface. The commercial Rey theme serves only as a base |
| Quality | Data checks, browser tests and speed measurements | 367 Playwright tests on desktop, tablet and phone, and automated accessibility checks for WCAG 2.2 AA |

## Architecture

```mermaid
flowchart TD
    suppliers["Supplier data<br>catalogue files"] --> process["Import process<br>fetch and check,<br>map and compare"]
    process --> shop["WooCommerce<br>products, basket, orders"]
    process --> cars["Vehicle tables<br>cars, fitment,<br>part numbers"]
    shop --> indexes["Two indexes<br>for search and for filters"]
    cars --> indexes
    indexes --> engine["Compatibility engine<br>search, filters, answers"]
    engine --> store["Storefront<br>displays the answers"]
```

Every supplier file passes through one import process. WooCommerce remains responsible for what a shop needs, and everything that concerns cars has its own tables. From both, the shop creates a search index and a filter index. **A single compatibility engine uses them to answer on every page**, and the storefront only displays the answers.

## Six answers instead of yes or no

The available data differs from product to product, so a simple yes or no is not enough.

| Answer | When the customer sees it |
|---|---|
| Fits | The supplier's list or a clear title names the selected car |
| Does not fit | There is clear evidence: a complete list from the supplier, or a title that names only other cars |
| Needs a check | The data is missing or not clear enough |
| Universal | The product suits every car |
| Universal, with a condition | The product suits every car under a condition, for example a certain type of socket |
| For specific cars | No car has been selected yet |

<p align="center">
  <img src="docs/images/answer.webp" width="60%" alt="Product page for floor mats with a green tick: they fit the visitor's Volkswagen Golf 7 from 2016">
</p>

The principle behind the table is strict: **"does not fit" requires clear evidence.** A product without data is never labelled "universal". The reason appears next to each answer, for example "for hatchback" or "check the socket type".

## One search for every spelling

Greek customers may type πατάκια (floor mats), patakia or ΠΑΤΑΚΙΑ, sometimes with the keyboard set to the wrong language. The search converts every word of the catalogue and of the query into a phonetic key, so all these spellings give the same results.

```mermaid
flowchart LR
    a["πατάκια"] --> key(["the same<br>phonetic key"])
    b["ΠΑΤΑΚΙΑ"] --> key
    c["patakia"] --> key
    d["pat;akia"] --> key
    key --> mats["Floor mats"]
```

A query can also contain a car. "πατάκια golf 7" is read as a product and a car, and each suggestion already shows whether it fits. For part numbers the rule is stricter: spaces, dots and dashes are ignored, but **a number that differs by one character is a different part**.

<p align="center">
  <img src="docs/images/search.webp" width="100%" alt="Live search for floor mats and golf 7. The first line suggests the Volkswagen Golf 7 as the selected car, and every product below shows that it fits">
</p>

## Filters with one bit per product

Each filter shows how many products remain, which is a demanding calculation for a catalogue of this size. The shop keeps a bit set for every value of every filter, with one bit per product. Two choices are combined with a single AND operation, without a new database query. The counts, the results and the compatibility of a whole list are calculated from the same sets, so they always agree.

## Results from tests

| Result | What was measured |
|---|---|
| 60,000+ | products in the catalogue |
| 200,000+ | recorded matches between products and cars |
| 12 ms | median time of 200 typical searches |
| 367 | browser tests passed on three screen sizes |
| 0 | errors in the automated accessibility checks for WCAG 2.2 AA |

The shop has not opened to the public, so these results come from tests.

## A decision and its cost

Some products name the compatible car only in their title. The shop accepts a clear title as an answer and states that the answer comes from the title. I tested this rule before applying it, by comparing titles with confirmed lists of compatible cars. When a title is not clear, the shop asks the customer to check. This costs the customer one more step, and it prevents a confident answer that could be wrong.

## Code sample

[![Code sample](https://github.com/IliasPis/car-cosmos-showcase/actions/workflows/code-sample.yml/badge.svg)](https://github.com/IliasPis/car-cosmos-showcase/actions/workflows/code-sample.yml)

The folder [`code-sample`](code-sample) contains a small PHP library for three questions of every large parts catalogue: **what did the customer mean, how many products are left after a filter, and does this part fit my car?** It has 73 tests, and all its products, cars and part numbers are invented.

| Topic | Code | Tests |
|---|---|---|
| One key for every spelling of a word | [`PhoneticKey`](code-sample/src/Search/PhoneticKey.php) | [`PhoneticKeyTest`](code-sample/tests/Search/PhoneticKeyTest.php) |
| Search by the beginning of each word | [`ProductSearch`](code-sample/src/Search/ProductSearch.php) | [`ProductSearchTest`](code-sample/tests/Search/ProductSearchTest.php) |
| Filters with one bit for each product | [`FacetIndex`](code-sample/src/Filters/FacetIndex.php) | [`FacetIndexTest`](code-sample/tests/Filters/FacetIndexTest.php) |
| Six answers, each with its reason | [`FitmentCheck`](code-sample/src/Fitment/FitmentCheck.php) | [`FitmentCheckTest`](code-sample/tests/Fitment/FitmentCheckTest.php) |

```bash
cd code-sample
composer install
composer test
composer demo
```

The [documentation of the sample](code-sample/README.md) explains the structure, the decisions and the limits.

## Credits

- **Name and logo:** Car Cosmos
- **Product texts and pictures:** the suppliers of the shop
- **Platform:** WordPress and WooCommerce, with the commercial Rey theme as a base

Text © 2026 Ilias Pisanos. The shop, its name, its logo and its pictures belong to their respective owners. The code sample has [its own licence](code-sample/LICENSE).
