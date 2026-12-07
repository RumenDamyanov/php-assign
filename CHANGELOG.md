# Changelog

## 0.2.0

- Require PHP 8.4 or newer. PHP 8.3 stays on 0.1.0-beta.1.
- CI tests PHP 8.4, 8.5, and 8.6. Coverage is collected on 8.4.
- Test with Pest 5 and PHPUnit 13.

## 0.1.0-beta.1

First beta of `rumenx/php-assign`.

- Solve a rectangular cost table with Hungarian, Jonker–Volgenant, auction, global greedy, greedy-by-row, or full enumeration.
- Exact solvers share one optimal total with the Rust crate and the Go module.
- A null cell is forbidden. Extra rows and columns come back unassigned.
