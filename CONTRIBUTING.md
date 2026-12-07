# Contributing to php-assign

Thanks for helping with php-assign.

## Setup

1. Fork the repository.
2. Clone your fork.
3. Install dependencies with `composer install`.
4. Create a branch for the change.

PHP 8.4 or newer is required.

## Tests and checks

```bash
composer quality
```

`composer quality` runs the tests, PHPStan, and the coding-standard check. The Rust crate and the Go module in the same family must keep the same totals on the shared examples.

## Pull requests

- Add tests for new behavior.
- Update the README and the wiki pages when the public API changes.
- Use a conventional commit such as `feat:`, `fix:`, `test:`, or `docs:`.

## Issues

Use the [GitHub issue tracker](https://github.com/RumenDamyanov/php-assign/issues). Include the PHP version, the solver, and a small cost table.

## Code of Conduct

Be respectful and inclusive. See [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).
