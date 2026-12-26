# Architecture

## Overview

The library has two public classes, `Sanitizer` and `Policy`, plus typed exceptions.

```
untrusted fragment
  -> length check (maxLength, bytes)
  -> parse with Dom\HTMLDocument as the children of <body>
  -> walk the tree once (depth check), serialize with our own serializer
  -> repeat until the output no longer changes (fixed point, at most 8 passes)
```

## Components

- `Policy` is an immutable allow-list: elements, attributes per element, global attributes, URL schemes and the two size limits. Names are validated (lower case letters, digits and hyphens, at most 64 characters). Elements in the removed-with-content list and the attributes `style`, `srcdoc`, `srcset` and any `on*` attribute can never be allowed.
- `Sanitizer::sanitize()` parses `<!DOCTYPE html><html><head></head><body>` followed by the input, so the fragment is parsed in body context.
- Elements outside the XHTML namespace (svg, math) are dropped with their content.
- Elements that are not allowed are unwrapped; elements in the removed-with-content list vanish with their children.
- Comments and processing instructions are skipped.
- `HtmlSanitizerException` is the interface every library exception implements; `errorCode()` returns a stable code.

## Decisions

- Own serializer: text escapes `&`, `<`, `>` and the no-break space; attribute values also escape `"`. Void elements are written without an end tag.
- Fixed point: the output is parsed and sanitized again until it is unchanged, at most 8 passes, then `SanitizationException` fails closed.
- Leading newline in `pre`, `listing` and `textarea`: the serializer restores one newline when the parser is observed to drop it (probed once per process).
- URL check: control, format and separator characters are removed, then a leading `scheme:` is looked up. A URL without a scheme is relative and accepted, including `//host`.
- Limits: input size is checked before parsing, nesting depth while walking.
- Errors: the library contract is an interface, because `LengthException` and `InvalidArgumentException` cannot share a base class; every exception extends the matching SPL class.
