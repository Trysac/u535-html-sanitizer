<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer;

/**
 * Allow-list HTML sanitizer built on the native HTML5 parser of PHP 8.4.
 *
 * The input is parsed as the children of a body element the way a browser does, walked once, and serialized again
 * with only the elements, attributes and URLs a Policy allows. The result is sanitized again until it no longer
 * changes, which makes sanitize() idempotent and closes parse and serialize round-trip gaps. No sanitizer replaces
 * a content security policy.
 */
final class Sanitizer
{
    private const HTML_NAMESPACE = 'http://www.w3.org/1999/xhtml';

    private const PREFIX = '<!DOCTYPE html><html><head></head><body>';

    private const MAX_PASSES = 8;

    private const LF = "\n";

    private const NBSP = "\u{A0}";

    private const VOID_ELEMENTS = [
        'area',
        'base',
        'br',
        'col',
        'embed',
        'hr',
        'img',
        'input',
        'link',
        'meta',
        'source',
        'track',
        'wbr',
    ];

    private const NEWLINE_ELEMENTS = ['listing', 'pre', 'textarea'];

    private static ?bool $dropsLeadingNewline = null;

    /**
     * Sanitizes an HTML fragment.
     *
     * @param string $html the untrusted HTML fragment (not a full document)
     * @param Policy|null $policy the allow-list policy, Policy::default() when null
     * @param int|null $maxLength the maximum input size in bytes, the limit of the policy when null
     *
     * @return string the sanitized fragment, safe to place in an HTML element context
     *
     * @throws InvalidPolicyException when $maxLength is negative
     * @throws InputTooLongException when the input is longer than the limit
     * @throws NestingTooDeepException when elements nest deeper than the policy allows
     * @throws SanitizationException when the output does not reach a fixed point
     */
    public static function sanitize(string $html, ?Policy $policy = null, ?int $maxLength = null): string
    {
        $policy ??= Policy::default();
        $limit = $maxLength ?? $policy->maxLength();
        if ($limit < 0) {
            throw InvalidPolicyException::because('maxLength must not be negative', (string) $limit);
        }
        if (strlen($html) > $limit) {
            throw InputTooLongException::exceeding($limit);
        }

        $current = $html;
        for ($pass = 0; $pass < self::MAX_PASSES; ++$pass) {
            $next = self::pass($current, $policy);
            if ($next === $current) {
                return $next;
            }
            $current = $next;
        }

        throw SanitizationException::unstable(self::MAX_PASSES);
    }

    private static function pass(string $html, Policy $policy): string
    {
        $document = \Dom\HTMLDocument::createFromString(self::PREFIX . $html, LIBXML_NOERROR, 'UTF-8');
        $body = $document->getElementsByTagName('body')->item(0);
        if (!$body instanceof \Dom\Element) {
            throw SanitizationException::missingBody();
        }

        return self::children($body, $policy, 1);
    }

    private static function children(\Dom\Node $parent, Policy $policy, int $depth): string
    {
        $out = '';
        foreach ($parent->childNodes as $child) {
            if ($child instanceof \Dom\Text) {
                $out .= self::escapeText($child->data);
            } elseif ($child instanceof \Dom\Element) {
                $out .= self::element($child, $policy, $depth);
            }
        }

        return $out;
    }

    private static function element(\Dom\Element $element, Policy $policy, int $depth): string
    {
        if ($depth > $policy->maxDepth()) {
            throw NestingTooDeepException::exceeding($policy->maxDepth());
        }

        $name = strtolower($element->localName);
        if (self::HTML_NAMESPACE !== $element->namespaceURI || $policy->removesContent($name)) {
            return '';
        }
        if (!$policy->isElementAllowed($name)) {
            return self::children($element, $policy, $depth + 1);
        }

        $open = '<' . $name . self::attributes($element, $policy, $name) . '>';
        if (in_array($name, self::VOID_ELEMENTS, true)) {
            return $open;
        }

        return $open . self::newlinePrefix($element, $name) . self::children($element, $policy, $depth + 1) . '</' . $name . '>';
    }

    private static function attributes(\Dom\Element $element, Policy $policy, string $name): string
    {
        $out = '';
        foreach ($element->attributes as $attribute) {
            /** @var \Dom\Attr $attribute */
            if (null !== $attribute->namespaceURI) {
                continue;
            }
            $attributeName = strtolower($attribute->name);
            if (!$policy->isAttributeAllowed($name, $attributeName)) {
                continue;
            }
            $value = $attribute->value;
            if ($policy->isUrlAttribute($attributeName) && !$policy->isUrlAllowed($value)) {
                continue;
            }
            $out .= ' ' . $attributeName . '="' . self::escapeAttribute($value) . '"';
        }

        return $out;
    }

    private static function newlinePrefix(\Dom\Element $element, string $name): string
    {
        if (!in_array($name, self::NEWLINE_ELEMENTS, true)) {
            return '';
        }
        $first = $element->firstChild;
        if ($first instanceof \Dom\Text && str_starts_with($first->data, self::LF) && self::dropsLeadingNewline()) {
            return self::LF;
        }

        return '';
    }

    private static function dropsLeadingNewline(): bool
    {
        if (null === self::$dropsLeadingNewline) {
            $document = \Dom\HTMLDocument::createFromString(
                self::PREFIX . '<pre>' . self::LF . self::LF . 'x</pre>',
                LIBXML_NOERROR,
                'UTF-8',
            );
            $pre = $document->getElementsByTagName('pre')->item(0);
            self::$dropsLeadingNewline = $pre instanceof \Dom\Element && self::LF . 'x' === $pre->textContent;
        }

        return self::$dropsLeadingNewline;
    }

    private static function escapeText(string $text): string
    {
        return strtr($text, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', self::NBSP => '&nbsp;']);
    }

    private static function escapeAttribute(string $value): string
    {
        return strtr($value, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '"' => '&quot;', self::NBSP => '&nbsp;']);
    }
}
