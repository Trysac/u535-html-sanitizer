<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer;

/**
 * Immutable allow-list policy: which elements, attributes and URL schemes survive sanitization.
 *
 * Every modifier returns a new policy and leaves the receiver untouched.
 */
final class Policy
{
    /** Default maximum input size in bytes. */
    public const DEFAULT_MAX_LENGTH = 1_000_000;

    /** Default maximum element nesting depth. */
    public const DEFAULT_MAX_DEPTH = 100;

    private const NAME_PATTERN = '/^[a-z][a-z0-9-]{0,63}$/D';

    private const SCHEME_PATTERN = '/^[a-z][a-z0-9+.-]{0,31}$/D';

    private const REMOVED_WITH_CONTENT = [
        'applet',
        'base',
        'embed',
        'frame',
        'frameset',
        'iframe',
        'link',
        'math',
        'meta',
        'noembed',
        'noframes',
        'noscript',
        'object',
        'plaintext',
        'script',
        'style',
        'svg',
        'template',
        'xmp',
    ];

    private const FORBIDDEN_ATTRIBUTES = ['srcdoc', 'srcset', 'style'];

    private const FORBIDDEN_SCHEMES = ['data', 'javascript', 'vbscript'];

    private const URL_ATTRIBUTES = [
        'action',
        'background',
        'cite',
        'codebase',
        'data',
        'formaction',
        'href',
        'icon',
        'longdesc',
        'manifest',
        'ping',
        'poster',
        'profile',
        'src',
        'usemap',
    ];

    private const DEFAULT_SCHEMES = ['http', 'https', 'mailto'];

    private const DEFAULT_GLOBAL_ATTRIBUTES = ['dir', 'lang', 'title'];

    private const DEFAULT_ELEMENTS = [
        'a' => ['href'],
        'abbr' => [],
        'b' => [],
        'blockquote' => ['cite'],
        'br' => [],
        'caption' => [],
        'code' => [],
        'col' => ['span'],
        'colgroup' => ['span'],
        'dd' => [],
        'del' => ['cite'],
        'div' => [],
        'dl' => [],
        'dt' => [],
        'em' => [],
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'h4' => [],
        'h5' => [],
        'h6' => [],
        'hr' => [],
        'i' => [],
        'ins' => ['cite'],
        'kbd' => [],
        'li' => [],
        'mark' => [],
        'ol' => ['reversed', 'start'],
        'p' => [],
        'pre' => [],
        'q' => ['cite'],
        's' => [],
        'samp' => [],
        'small' => [],
        'span' => [],
        'strong' => [],
        'sub' => [],
        'sup' => [],
        'table' => [],
        'tbody' => [],
        'td' => ['colspan', 'rowspan'],
        'tfoot' => [],
        'th' => ['colspan', 'rowspan', 'scope'],
        'thead' => [],
        'tr' => [],
        'u' => [],
        'ul' => [],
    ];

    /** @var array<string, array<string, true>> */
    private readonly array $elements;

    /** @var array<string, true> */
    private readonly array $globalAttributes;

    /** @var list<string> */
    private readonly array $schemes;

    private readonly int $maxLength;

    private readonly int $maxDepth;

    /**
     * @param array<string, array<string, true>> $elements the allowed attributes by allowed element
     * @param array<string, true> $globalAttributes attributes allowed on every allowed element
     * @param list<string> $schemes the allowed URL schemes in lower case
     * @param int $maxLength the maximum input size in bytes
     * @param int $maxDepth the maximum element nesting depth
     */
    private function __construct(array $elements, array $globalAttributes, array $schemes, int $maxLength, int $maxDepth)
    {
        $this->elements = $elements;
        $this->globalAttributes = $globalAttributes;
        $this->schemes = $schemes;
        $this->maxLength = $maxLength;
        $this->maxDepth = $maxDepth;
    }

    /**
     * Returns the default policy: common text, list, table and link elements, no images, http, https and mailto URLs.
     */
    public static function default(): self
    {
        $elements = [];
        foreach (self::DEFAULT_ELEMENTS as $name => $attributes) {
            $elements[$name] = array_fill_keys($attributes, true);
        }

        return new self(
            $elements,
            array_fill_keys(self::DEFAULT_GLOBAL_ATTRIBUTES, true),
            self::DEFAULT_SCHEMES,
            self::DEFAULT_MAX_LENGTH,
            self::DEFAULT_MAX_DEPTH,
        );
    }

    /**
     * Returns a policy that allows no element at all, so only escaped text survives.
     */
    public static function empty(): self
    {
        return new self([], [], self::DEFAULT_SCHEMES, self::DEFAULT_MAX_LENGTH, self::DEFAULT_MAX_DEPTH);
    }

    /**
     * Returns a new policy that also allows the element with the given attributes.
     *
     * @param string $element the element name, matched case-insensitively
     * @param list<string> $attributes attribute names to allow on the element, added to those already allowed
     *
     * @throws InvalidPolicyException when the element can never be allowed or a name is malformed, or when an attribute
     *                                starts with "on" or is style, srcdoc or srcset
     */
    public function allow(string $element, array $attributes = []): self
    {
        $name = self::elementName($element);
        $allowed = $this->elements[$name] ?? [];
        foreach ($attributes as $attribute) {
            $allowed[self::attributeName($attribute)] = true;
        }
        $elements = $this->elements;
        $elements[$name] = $allowed;

        return $this->copy(elements: $elements);
    }

    /**
     * Returns a new policy that no longer allows the element (it is then unwrapped).
     *
     * @param string $element the element name, matched case-insensitively
     *
     * @throws InvalidPolicyException when the name is malformed
     */
    public function disallow(string $element): self
    {
        $name = self::plainName($element, 'invalid element name');
        $elements = $this->elements;
        unset($elements[$name]);

        return $this->copy(elements: $elements);
    }

    /**
     * Returns a new policy that allows the attributes on every allowed element.
     *
     * @param list<string> $attributes attribute names to allow everywhere
     *
     * @throws InvalidPolicyException when a name is malformed, starts with "on" or is style, srcdoc or srcset
     */
    public function allowGlobalAttributes(array $attributes): self
    {
        $global = $this->globalAttributes;
        foreach ($attributes as $attribute) {
            $global[self::attributeName($attribute)] = true;
        }

        return $this->copy(globalAttributes: $global);
    }

    /**
     * Returns a new policy whose URL attributes accept exactly these schemes (relative URLs are always accepted).
     *
     * @param list<string> $schemes the schemes, matched case-insensitively
     *
     * @throws InvalidPolicyException when a scheme is malformed or is javascript, vbscript or data
     */
    public function withSchemes(array $schemes): self
    {
        $normalised = [];
        foreach ($schemes as $scheme) {
            $lower = strtolower($scheme);
            if (1 !== preg_match(self::SCHEME_PATTERN, $lower)) {
                throw InvalidPolicyException::because('invalid URL scheme', $scheme);
            }
            if (in_array($lower, self::FORBIDDEN_SCHEMES, true)) {
                throw InvalidPolicyException::because('URL scheme can never be allowed', $scheme);
            }
            $normalised[$lower] = true;
        }

        return $this->copy(schemes: array_keys($normalised));
    }

    /**
     * Returns a new policy with another maximum input size.
     *
     * @param int $maxLength the maximum input size in bytes, zero or more
     *
     * @throws InvalidPolicyException when the value is negative
     */
    public function withMaxLength(int $maxLength): self
    {
        if ($maxLength < 0) {
            throw InvalidPolicyException::because('maxLength must not be negative', (string) $maxLength);
        }

        return $this->copy(maxLength: $maxLength);
    }

    /**
     * Returns a new policy with another maximum element nesting depth.
     *
     * @param int $maxDepth the maximum depth, one or more
     *
     * @throws InvalidPolicyException when the value is below one
     */
    public function withMaxDepth(int $maxDepth): self
    {
        if ($maxDepth < 1) {
            throw InvalidPolicyException::because('maxDepth must be at least 1', (string) $maxDepth);
        }

        return $this->copy(maxDepth: $maxDepth);
    }

    /**
     * Tells whether the element is kept (otherwise it is unwrapped or removed).
     *
     * @param string $element the element name
     */
    public function isElementAllowed(string $element): bool
    {
        return isset($this->elements[strtolower($element)]);
    }

    /**
     * Tells whether the attribute is kept on the element.
     *
     * @param string $element the element name
     * @param string $attribute the attribute name
     */
    public function isAttributeAllowed(string $element, string $attribute): bool
    {
        $name = strtolower($attribute);

        return isset($this->globalAttributes[$name]) || isset($this->elements[strtolower($element)][$name]);
    }

    /**
     * Tells whether the attribute holds a URL that must pass the scheme check.
     *
     * @param string $attribute the attribute name
     */
    public function isUrlAttribute(string $attribute): bool
    {
        return in_array(strtolower($attribute), self::URL_ATTRIBUTES, true);
    }

    /**
     * Tells whether the element is removed together with its content instead of being unwrapped.
     *
     * @param string $element the element name
     */
    public function removesContent(string $element): bool
    {
        return in_array(strtolower($element), self::REMOVED_WITH_CONTENT, true);
    }

    /**
     * Tells whether the URL is relative or uses an allowed scheme.
     *
     * Control characters, whitespace and invisible format characters are ignored when looking for the scheme, so
     * tabs, new lines and entities such as "java&#10;script:" cannot hide it. Invalid UTF-8 is refused.
     *
     * @param string $url the attribute value after HTML decoding
     */
    public function isUrlAllowed(string $url): bool
    {
        $clean = preg_replace('/[\p{Cc}\p{Cf}\p{Z}]+/u', '', $url);
        if (null === $clean) {
            return false;
        }
        if (1 !== preg_match('/^([a-z][a-z0-9+.\-]*):/i', $clean, $matches)) {
            return true;
        }

        return in_array(strtolower($matches[1]), $this->schemes, true);
    }

    /**
     * Returns the allowed element names, sorted.
     *
     * @return list<string> the element names
     */
    public function elements(): array
    {
        $names = array_keys($this->elements);
        sort($names);

        return $names;
    }

    /**
     * Returns the allowed URL schemes.
     *
     * @return list<string> the schemes in lower case
     */
    public function schemes(): array
    {
        return $this->schemes;
    }

    /**
     * Returns the maximum input size in bytes.
     */
    public function maxLength(): int
    {
        return $this->maxLength;
    }

    /**
     * Returns the maximum element nesting depth.
     */
    public function maxDepth(): int
    {
        return $this->maxDepth;
    }

    /**
     * @param array<string, array<string, true>>|null $elements replacement elements
     * @param array<string, true>|null $globalAttributes replacement global attributes
     * @param list<string>|null $schemes replacement schemes
     * @param int|null $maxLength replacement input size limit
     * @param int|null $maxDepth replacement depth limit
     */
    private function copy(
        ?array $elements = null,
        ?array $globalAttributes = null,
        ?array $schemes = null,
        ?int $maxLength = null,
        ?int $maxDepth = null,
    ): self {
        return new self(
            $elements ?? $this->elements,
            $globalAttributes ?? $this->globalAttributes,
            $schemes ?? $this->schemes,
            $maxLength ?? $this->maxLength,
            $maxDepth ?? $this->maxDepth,
        );
    }

    private static function plainName(string $name, string $reason): string
    {
        $normal = strtolower($name);
        if (1 !== preg_match(self::NAME_PATTERN, $normal)) {
            throw InvalidPolicyException::because($reason, $name);
        }

        return $normal;
    }

    private static function elementName(string $name): string
    {
        $normal = self::plainName($name, 'invalid element name');
        if (in_array($normal, self::REMOVED_WITH_CONTENT, true)) {
            throw InvalidPolicyException::because('element can never be allowed', $name);
        }

        return $normal;
    }

    private static function attributeName(string $name): string
    {
        $normal = self::plainName($name, 'invalid attribute name');
        if (str_starts_with($normal, 'on') || in_array($normal, self::FORBIDDEN_ATTRIBUTES, true)) {
            throw InvalidPolicyException::because('attribute can never be allowed', $name);
        }

        return $normal;
    }
}
