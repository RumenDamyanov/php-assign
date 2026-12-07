# php-assign

[![CI](https://github.com/RumenDamyanov/php-assign/actions/workflows/ci.yml/badge.svg)](https://github.com/RumenDamyanov/php-assign/actions/workflows/ci.yml)
[![Analyze](https://github.com/RumenDamyanov/php-assign/actions/workflows/analyze.yml/badge.svg)](https://github.com/RumenDamyanov/php-assign/actions/workflows/analyze.yml)
[![Style](https://github.com/RumenDamyanov/php-assign/actions/workflows/style.yml/badge.svg)](https://github.com/RumenDamyanov/php-assign/actions/workflows/style.yml)
[![CodeQL](https://github.com/RumenDamyanov/php-assign/actions/workflows/github-code-scanning/codeql/badge.svg)](https://github.com/RumenDamyanov/php-assign/actions/workflows/github-code-scanning/codeql)
[![Dependabot](https://github.com/RumenDamyanov/php-assign/actions/workflows/dependabot/dependabot-updates/badge.svg)](https://github.com/RumenDamyanov/php-assign/actions/workflows/dependabot/dependabot-updates)
[![codecov](https://codecov.io/gh/RumenDamyanov/php-assign/branch/master/graph/badge.svg)](https://codecov.io/gh/RumenDamyanov/php-assign)

`rumenx/php-assign` solves the linear assignment problem for PHP 8.4+. Pass a rectangular cost table and a solver. It returns row–column pairs and the total of those costs.

A `null` cell is forbidden. The package does not know what a row or a column means. One call is one batch. The same totals are produced by [go-assign](https://github.com/RumenDamyanov/go-assign) (`go.rumenx.com/assign`) and [rust-assign](https://github.com/RumenDamyanov/rust-assign) (`rumenx-assign`).

## Recommended projects

- [php-calendar](https://github.com/RumenDamyanov/php-calendar) — RFC 5545 calendar files
- [php-chatbot](https://github.com/RumenDamyanov/php-chatbot) — AI chat completions
- [php-feed](https://github.com/RumenDamyanov/php-feed) — RSS, Atom, and JSON Feed
- [php-geolocation](https://github.com/RumenDamyanov/php-geolocation) — Cloudflare visitor country and language
- [php-langid](https://github.com/RumenDamyanov/php-langid) — language detection for text and files
- [php-seo](https://github.com/RumenDamyanov/php-seo) — meta tags, structured data, and SEO helpers
- [php-sitemap](https://github.com/RumenDamyanov/php-sitemap) — XML, HTML, text, and Google News sitemaps
- [php-vcard](https://github.com/RumenDamyanov/php-vcard) — vCard contact files

## Installation

```bash
composer require rumenx/php-assign
```

## A batch

```php
use Rumenx\PhpAssign\Assign;
use Rumenx\PhpAssign\Solver;

$eta = [[8, 4, 7], [5, 9, 6], [6, 3, 5]];

$optimal = Assign::minimize($eta);
// total 14, pairs [0, 1], [1, 0], [2, 2]

$greedy = Assign::minimize($eta, Solver::Greedy);
// total 15
```

`Solver::Hungarian` is the default. `JonkerVolgenant` and `Auction` return that same total. `GreedyByRow` walks the rows in order. `Enumerate` accepts at most 10 on a side.

A forbidden pair is `null`. A short side leaves the extra indexes in `unassignedRows()` or `unassignedCols()`.

```php
$orders = [[10, null, 12], [7, 9, 8], [15, 6, 11]];
$dispatch = Assign::minimize($orders);
// total 24

$taxis = [[4, 8, 6], [9, 3, 7]];
$served = Assign::minimize($taxis);
// total 7, unassigned column 2
```

`Assign::maximize()` uses the same cells and reports the larger sum, for preference points or fit scores.

## Development

```bash
composer quality
```

`composer quality` runs Pest, PHPStan, and PHPCS. `wiki/scripts/update-wiki.sh` checks the local wiki pages.

## License

MIT. See [LICENSE.md](LICENSE.md).
