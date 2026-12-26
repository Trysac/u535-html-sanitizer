# Security

## Threat model

The library sanitizes untrusted HTML fragments that will be inserted into an HTML element context of a page (for example inside a `div`).

Defended against:

- Script execution through `script` elements, `on*` event handler attributes and `javascript:`, `vbscript:` and `data:` URLs, including obfuscation with case, tabs, new lines, control characters, invisible characters and character references.
- Dangerous containers: `iframe`, `object`, `embed`, `style`, `template`, `svg`, `math`, `noscript`, `xmp` and similar are removed with their content.
- Mutation XSS: the output is parsed and sanitized again until it is unchanged; if it does not stabilise within 8 passes, the call fails.
- Resource exhaustion: input size (`maxLength`, default 1000000 bytes) and element nesting depth (`maxDepth`, default 100) are limited and fail with typed exceptions.

Not defended against:

- A missing content security policy. No sanitizer replaces one; send a strict `Content-Security-Policy` header.
- CSS. The `style` attribute and `style` element are always removed; nothing cleans CSS.
- Contexts other than an HTML element body: do not put the output into an attribute value, a script, a style or a URL.
- Attributes you allow yourself. `id` and `name` can enable DOM clobbering, `target` can enable tabnabbing without `rel`, and `class` can interact with your CSS. The default policy allows none of them.
- Protocol-relative and relative URLs: `//host/path` is relative and is accepted.
- Bugs in the HTML parser of the PHP build you run. The library relies on `Dom\HTMLDocument` (PHP 8.4) behaving like the HTML Living Standard.

## Fail closed

If the output does not reach a fixed point within 8 passes, `SanitizationException` is thrown instead of returning unverified markup. Messages contain at most a 40-byte excerpt of a rejected policy value and no input content.

## Reporting

Report vulnerabilities privately as described in the root `SECURITY.md`.
