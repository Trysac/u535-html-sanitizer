# Testing

## Running

```sh
php vendor/bin/phpunit   # PHPUnit tests, property tests included
php scripts/check.php    # every gate, as CI and the factory run it
```

## Test files

- `tests/SanitizerTest.php`: data-provider cases for the default policy (removal of dangerous elements, URL schemes, attribute filtering, comments, unclosed tags), fixed-point checks, custom policies, length and depth limits.
- `tests/PolicyTest.php`: forbidden and malformed element and attribute names, URL scheme checks, immutability of `Policy`, limits and default shape.
- `tests/ExceptionsTest.php`: messages and stable error codes of the four exception classes.
- `tests/TextPropertiesTest.php`: 500 generated inputs from a fixed seed (`Random\Randomizer` over `Mt19937`), checking idempotence and that the output has no violations according to `tests/OutputInspector.php`.
- `tests/ReadmeTest.php`: runs each PHP example of the README in a separate process and compares its output with the documented output.
- `tests/OutputInspector.php` is a helper, not a test: it re-parses output and reports dangerous elements, `on*` and `style` attributes and dangerous URL schemes.
- `tests/fixtures/xss-payloads.txt`: hand-written payloads, each line with its source noted.

## Policy

- Line coverage of `src/` must stay at or above 80 %; the gate fails below it.
- Tests exercise the public API and assert returned values, thrown exceptions and their messages.
- Each bug fix starts with a failing test that reproduces it.
- Tests are deterministic: no network, no wall clock, no dependence on test order.

## Layout

Tests live in `tests/` in the namespace `Trysac\HtmlSanitizer\Tests`. Fixtures go in `tests/fixtures/` (read them with `__DIR__ . '/fixtures/...'`).
