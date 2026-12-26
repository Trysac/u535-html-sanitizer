# Project record

## Objective

Provide an allow-list HTML sanitizer for PHP 8.4, built on the native HTML5 parser, that keeps only the elements, attributes and URL schemes a policy allows and returns output that is stable under repeated sanitization.

## Scope

- In scope: the public API documented in [README.md](../README.md): `Sanitizer::sanitize()` and the immutable `Policy` value object, with typed exceptions and URL scheme rules.
- Out of scope: CSS cleaning (the `style` attribute is always removed), full HTML documents, Markdown, and anything that needs dependencies or I/O without an accepted ADR.

## Timeline

| Date | Event                                                 |
| ---- | ----------------------------------------------------- |
| 2026 | Repository created from the factory utility template. |

## Effort metrics

Measured values only; a value that has not been measured stays "pending measurement".

| Metric                  | Value               |
| ----------------------- | ------------------- |
| Tokens (input / output) | 164164 / 111934     |
| Hours (human)           | pending measurement |
| Cost (USD)              | 0.6777              |
