# Sanitize by parsing with Dom\HTMLDocument, serializing ourselves and iterating to a fixed point

Status: accepted (generated, pending human review)

## Context

Regular expressions and deny lists let new XSS payloads through. PHP 8.4 ships Dom\HTMLDocument, a spec-compliant HTML5 parser, and no third-party dependency is allowed. Sanitizers built on parse-then-serialize can still be bypassed by mutation XSS: markup that changes shape when the serialized output is parsed again, for example parser fixups, foster parenting and the dropped newline after pre. The specification also demands idempotence and several error types that cannot share an SPL base class.

## Decision

Parse the fragment inside a fixed body prefix with Dom\HTMLDocument, walk the tree once against an immutable allow-list Policy, and write the output with our own serializer (escaping, void elements) instead of relying on the DOM serializer. Re-parse and re-sanitize the output until it is unchanged, with at most 8 passes, and throw SanitizationException when it never stabilises. Remove script, style, iframe, object, template, svg, math and similar elements with their content; unwrap other unknown elements; check URL attributes after stripping control, format and separator characters. Enforce a byte limit before parsing and a depth limit while walking. Use the HtmlSanitizerException interface with errorCode() as the library error contract, with each exception extending the SPL class the specification names.

## Consequences

Output is idempotent by construction and mutation gaps are closed because the final string is a verified fixed point. The cost is one extra parse per call and a hard failure in the unlikely case of non-convergence. The library depends on the behaviour of the PHP 8.4 HTML parser, including a one-time probe of its pre newline handling. Callers catch library errors through an interface instead of a common base class. A policy cannot allow style, on* attributes or dangerous elements, which trades flexibility for safety. Allowed URL attributes accept relative URLs, including protocol-relative ones.
