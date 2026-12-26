# html-sanitizer

Allow-list HTML sanitizer for PHP 8.4 built on the native HTML5 parser (`Dom\HTMLDocument`), with URL scheme rules and a suite of XSS payloads.

Cleaning user HTML with regular expressions or a deny list lets new payloads through. This library parses the fragment as a browser does, walks the tree once, keeps only what an immutable `Policy` allows and serializes it again.

## Install

The package is not published yet; install it from the repository. It needs PHP 8.4 or newer with the `dom` extension.

```sh
composer config repositories.html-sanitizer vcs https://github.com/Trysac/u535-html-sanitizer
composer require trysac/u535-html-sanitizer:dev-main
```

## Usage

```php
<?php
require 'vendor/autoload.php';

use Trysac\HtmlSanitizer\Policy;
use Trysac\HtmlSanitizer\Sanitizer;

echo Sanitizer::sanitize('<p onclick="x()">Hi <b>there</b></p>'), "\n";
$policy = Policy::default()->allow('img', ['src', 'alt']);
echo Sanitizer::sanitize('<img src="/a.png" alt="A" onerror="x()">', $policy), "\n";
```

Output:

```text
<p>Hi <b>there</b></p>
<img src="/a.png" alt="A">
```

This block is executed as written by the test suite (`tests/ReadmeTest.php`), in a separate PHP process, and its output is compared with the block above.

## Public API

- `Sanitizer::sanitize(string $html, ?Policy $policy = null, ?int $maxLength = null): string` returns the sanitized fragment. The default policy is `Policy::default()`.
- `Policy::default()` allows common text, list, table and link elements, the attributes `dir`, `lang` and `title` globally, and the schemes `http`, `https` and `mailto`. Images are not allowed.
- `Policy::empty()` allows no element.
- `Policy::allow(string $element, array $attributes = [])`, `disallow(string $element)`, `allowGlobalAttributes(array $attributes)`, `withSchemes(array $schemes)`, `withMaxLength(int $maxLength)` and `withMaxDepth(int $maxDepth)` return a new policy; the receiver is unchanged.
- `Policy::elements()`, `schemes()`, `maxLength()`, `maxDepth()`, `isElementAllowed()`, `isAttributeAllowed()`, `isUrlAttribute()`, `removesContent()` and `isUrlAllowed()` inspect a policy.
- Behaviour: `script`, `style`, `iframe`, `object`, `template`, `svg`, `math` and other listed elements are removed with their content; other disallowed elements are unwrapped; comments and processing instructions are removed; the `style` attribute and every `on*` attribute can never be allowed; the output is sanitized again until it stops changing, so `sanitize(sanitize($x)) === sanitize($x)`.

## Errors and limits

- Input above `maxLength` (default 1000000 bytes) throws `InputTooLongException`, which extends `LengthException`, code `input_too_long`.
- Elements nested deeper than `maxDepth` (default 100) throw `NestingTooDeepException`, which extends `LengthException`, code `nesting_too_deep`.
- Policy mistakes (forbidden or malformed names, negative limits, forbidden schemes) throw `InvalidPolicyException`, which extends `InvalidArgumentException`, code `invalid_policy`.
- Output that does not reach a fixed point within 8 passes throws `SanitizationException`, code `sanitization_failed`.
- Every exception implements `HtmlSanitizerException` with `errorCode()`.
- URL schemes are matched after removing control, format and separator characters; invalid UTF-8 is refused.

## Why not DOMPurify-style deny lists

A deny list must anticipate every payload. This library instead allows only what a policy names, so unknown markup is dropped or reduced to text.

## What this is not

No sanitizer replaces a content security policy. Send a strict `Content-Security-Policy` header as a second line of defence. CSS cleaning is out of scope (the `style` attribute is always removed), as are full documents and Markdown. See [docs/SECURITY.md](docs/SECURITY.md) for the threat model.

## How to verify

```sh
composer install
php vendor/bin/phpunit
php scripts/check.php
```

The XSS payloads live in `tests/fixtures/xss-payloads.txt`, one per line with its source noted. They are written by hand in the style of public collections (OWASP, the HTML5 Security Cheatsheet, DOMPurify mutation classes) and are not copied verbatim. No conformance suite is run: none is claimed.

## Licence

MIT.
