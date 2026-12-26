<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\HtmlSanitizer\Sanitizer;

/**
 * Tests of how text content and character references are handled by the sanitizer.
 *
 * @internal
 */
final class TextTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function textCases(): iterable
    {
        return [
            'plain text' => ['plain', 'plain'],
            'ampersand escaped' => ['Hi & bye', 'Hi &amp; bye'],
            'angle brackets escaped' => ['1 < 2 > 0', '1 &lt; 2 &gt; 0'],
            'escaped markup stays text' => ['&lt;script&gt;alert(1)&lt;/script&gt;', '&lt;script&gt;alert(1)&lt;/script&gt;'],
            'non breaking space' => ['x&nbsp;y', 'x&nbsp;y'],
            'named entity decoded' => ['caf&eacute;', 'caf' . chr(195) . chr(169)],
            'numeric entity decoded' => ['&#233;', chr(195) . chr(169)],
            'raw text of an unwrapped textarea is escaped' => ['<textarea><b>x</b></textarea>', '&lt;b&gt;x&lt;/b&gt;'],
            'text around removed element' => ['a<script>1</script>b', 'ab'],
        ];
    }

    #[DataProvider('textCases')]
    public function testTextIsEscapedForAnElementContext(string $input, string $want): void
    {
        self::assertSame($want, Sanitizer::sanitize($input));
    }

    public function testInvalidUtf8IsReplacedSoTheOutputIsValid(): void
    {
        $output = Sanitizer::sanitize('a' . chr(255) . 'b');
        self::assertSame(1, preg_match('//u', $output));
        self::assertStringStartsWith('a', $output);
        self::assertStringEndsWith('b', $output);
    }

    public function testNulBytesDoNotSurviveInTagNames(): void
    {
        $output = Sanitizer::sanitize('<scr' . chr(0) . 'ipt>alert(1)</scr' . chr(0) . 'ipt>');
        self::assertSame([], OutputInspector::violations($output));
        self::assertStringNotContainsString('<', $output);
    }
}
