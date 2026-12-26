<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer\Tests;

/**
 * Re-parses sanitized output and reports anything a browser could execute.
 *
 * @internal
 */
final class OutputInspector
{
    private const DANGEROUS_ELEMENTS = [
        'applet',
        'base',
        'embed',
        'frame',
        'frameset',
        'iframe',
        'link',
        'math',
        'meta',
        'noscript',
        'object',
        'script',
        'style',
        'svg',
        'template',
    ];

    private const URL_ATTRIBUTES = ['action', 'background', 'cite', 'data', 'formaction', 'href', 'poster', 'src', 'xlink:href'];

    /**
     * Lists the problems found in an HTML fragment.
     *
     * @param string $html the sanitized fragment to inspect
     *
     * @return list<string> one entry per problem, empty when the fragment is inert
     */
    public static function violations(string $html): array
    {
        $document = \Dom\HTMLDocument::createFromString(
            '<!DOCTYPE html><html><head></head><body>' . $html,
            0,
            'UTF-8',
        );
        $problems = [];
        foreach ($document->querySelectorAll('*') as $node) {
            /** @var \Dom\Element $node */
            $tag = strtolower($node->localName);
            if (in_array($tag, self::DANGEROUS_ELEMENTS, true)) {
                $problems[] = 'element ' . $tag;
            }
            foreach ($node->attributes as $attribute) {
                /** @var \Dom\Attr $attribute */
                $name = strtolower($attribute->name);
                if (str_starts_with($name, 'on')) {
                    $problems[] = 'attribute ' . $name;
                }
                if ('style' === $name) {
                    $problems[] = 'attribute style';
                }
                if (in_array($name, self::URL_ATTRIBUTES, true)) {
                    $url = preg_replace('/[\x00-\x20\x7F]+/', '', $attribute->value) ?? '';
                    if (1 === preg_match('/^(javascript|vbscript|data):/i', $url)) {
                        $problems[] = 'url ' . $name;
                    }
                }
            }
        }

        return $problems;
    }
}
