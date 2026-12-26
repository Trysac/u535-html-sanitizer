<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\HtmlSanitizer\HtmlSanitizerException;
use Trysac\HtmlSanitizer\NestingTooDeepException;
use Trysac\HtmlSanitizer\Policy;
use Trysac\HtmlSanitizer\Sanitizer;

/**
 * Tests of Sanitizer::sanitize() against the specification.
 *
 * @internal
 */
final class SanitizerTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function defaultPolicyCases(): iterable
    {
        return [
            'event handler removed' => ['<p onclick="x()">Hi <b>there</b></p>', '<p>Hi <b>there</b></p>'],
            'script removed with content' => ['<script>alert(1)</script>ok', 'ok'],
            'style removed with content' => ['<style>a{}</style>ok', 'ok'],
            'iframe removed with content' => ['<iframe src="x">t</iframe>ok', 'ok'],
            'object removed with content' => ['<object>t</object>ok', 'ok'],
            'template removed with content' => ['<template><b>t</b></template>ok', 'ok'],
            'svg removed with content' => ['<svg><a>t</a></svg>ok', 'ok'],
            'math removed with content' => ['<math><mi>t</mi></math>ok', 'ok'],
            'xmp removed with content' => ['<xmp><b>t</b></xmp>ok', 'ok'],
            'unknown element unwrapped' => ['<foo>text</foo>', 'text'],
            'nested unknown elements unwrapped' => ['<foo><bar>a</bar><b>b</b></foo>', 'a<b>b</b>'],
            'javascript url dropped' => ['<a href="javascript:alert(1)">x</a>', '<a>x</a>'],
            'http kept' => ['<a href="http://example.com/">x</a>', '<a href="http://example.com/">x</a>'],
            'https kept' => ['<a href="https://example.com/">x</a>', '<a href="https://example.com/">x</a>'],
            'mailto kept' => ['<a href="mailto:someone@example.org">m</a>', '<a href="mailto:someone@example.org">m</a>'],
            'absolute path kept' => ['<a href="/a/b">x</a>', '<a href="/a/b">x</a>'],
            'relative path kept' => ['<a href="a/b?c#d">x</a>', '<a href="a/b?c#d">x</a>'],
            'fragment kept' => ['<a href="#top">x</a>', '<a href="#top">x</a>'],
            'query ampersand re-escaped' => ['<a href="http://example.com/x?a=1&amp;b=2">x</a>', '<a href="http://example.com/x?a=1&amp;b=2">x</a>'],
            'new line entity refused' => ['<a href="java&#10;script:alert(1)">x</a>', '<a>x</a>'],
            'tab entity refused' => ['<a href="java&#9;script:alert(1)">x</a>', '<a>x</a>'],
            'mixed case refused' => ['<a href="JaVaScRiPt:alert(1)">x</a>', '<a>x</a>'],
            'hex entity refused' => ['<a href="&#x6A;avascript:alert(1)">x</a>', '<a>x</a>'],
            'leading space refused' => ['<a href=" javascript:alert(1)">x</a>', '<a>x</a>'],
            'control character refused' => ['<a href="&#x01;javascript:alert(1)">x</a>', '<a>x</a>'],
            'vbscript refused' => ['<a href="vbscript:msgbox(1)">x</a>', '<a>x</a>'],
            'data url refused' => ['<a href="data:text/html,x">x</a>', '<a>x</a>'],
            'cite url checked' => ['<blockquote cite="javascript:x">q</blockquote>', '<blockquote>q</blockquote>'],
            'non url attribute untouched' => ['<p title="javascript:alert(1)">x</p>', '<p title="javascript:alert(1)">x</p>'],
            'allowed attributes kept' => ['<a href="/x" title="t" lang="en">x</a>', '<a href="/x" title="t" lang="en">x</a>'],
            'style attribute removed' => ['<p style="color:red">x</p>', '<p>x</p>'],
            'unlisted attribute removed' => ['<p id="a" class="b">x</p>', '<p>x</p>'],
            'attribute quotes escaped' => ["<p title='x&quot;y'>t</p>", '<p title="x&quot;y">t</p>'],
            'comment removed' => ['a<!-- c -->b', 'ab'],
            'processing instruction removed' => ['a<?php echo 1 ?>b', 'ab'],
            'unclosed paragraphs closed' => ['<p>one<p>two', '<p>one</p><p>two</p>'],
            'unclosed bold closed' => ['<b>bold', '<b>bold</b>'],
            'upper case tags lowered' => ['<P>x</P>', '<p>x</p>'],
            'table gets a body' => ['<table><tr><td>x</td></tr></table>', '<table><tbody><tr><td>x</td></tr></tbody></table>'],
            'list kept' => ['<ol start="3"><li>x</li></ol>', '<ol start="3"><li>x</li></ol>'],
            'empty input' => ['', ''],
            'only a script' => ['<script>alert(1)</script>', ''],
            'img not in default policy' => ['<img src="/a.png">t', 't'],
        ];
    }

    #[DataProvider('defaultPolicyCases')]
    public function testDefaultPolicy(string $input, string $want): void
    {
        self::assertSame($want, Sanitizer::sanitize($input));
    }

    #[DataProvider('defaultPolicyCases')]
    public function testExpectedOutputIsAFixedPoint(string $input, string $want): void
    {
        self::assertSame($want, Sanitizer::sanitize($want));
        self::assertSame(Sanitizer::sanitize($input), Sanitizer::sanitize(Sanitizer::sanitize($input)));
    }

    public function testAnExtendedPolicyKeepsTheAllowedImageAttributesOnly(): void
    {
        $policy = Policy::default()->allow('img', ['src', 'alt']);
        $input = '<img src="/a.png" alt="A" onerror="x()" width="3">';
        self::assertSame('<img src="/a.png" alt="A">', Sanitizer::sanitize($input, $policy));
        self::assertSame('<img alt="x">', Sanitizer::sanitize('<img src="javascript:alert(1)" alt="x">', $policy));
    }

    public function testTheOriginalPolicyIsNotChangedByAllow(): void
    {
        $original = Policy::default();
        $original->allow('img', ['src']);
        self::assertSame('t', Sanitizer::sanitize('<img src="/a.png">t', $original));
    }

    public function testADisallowedElementIsUnwrapped(): void
    {
        $policy = Policy::default()->disallow('a');
        self::assertSame('t', Sanitizer::sanitize('<a href="/x">t</a>', $policy));
    }

    public function testGlobalAttributesApplyToEveryAllowedElement(): void
    {
        $policy = Policy::empty()->allow('p')->allowGlobalAttributes(['id']);
        self::assertSame('<p id="x">y</p>', Sanitizer::sanitize('<p id="x" class="c">y</p>', $policy));
    }

    public function testRestrictedSchemesRefuseHttp(): void
    {
        $policy = Policy::default()->withSchemes(['https']);
        self::assertSame('<a>x</a>', Sanitizer::sanitize('<a href="http://example.com/">x</a>', $policy));
        self::assertSame('<a href="https://example.com/">x</a>', Sanitizer::sanitize('<a href="https://example.com/">x</a>', $policy));
        self::assertSame('<a href="/rel">x</a>', Sanitizer::sanitize('<a href="/rel">x</a>', $policy));
    }

    public function testALeadingNewlineInPreIsPreserved(): void
    {
        $input = '<pre>' . chr(10) . chr(10) . 'x</pre>';
        self::assertSame($input, Sanitizer::sanitize($input));
        $many = '<pre>' . str_repeat(chr(10), 10) . 'x</pre>';
        $once = Sanitizer::sanitize($many);
        self::assertSame($once, Sanitizer::sanitize($once));
    }

    public function testPolicyThatAllowsOnlyCellsStaysIdempotent(): void
    {
        $policy = Policy::empty()->allow('td')->allow('tr');
        $once = Sanitizer::sanitize('<table><tr><td>x</td></tr></table><td>y</td>', $policy);
        self::assertSame($once, Sanitizer::sanitize($once, $policy));
    }

    public function testInputAboveTheDefaultMaxLengthIsRejected(): void
    {
        $this->expectException(\LengthException::class);
        Sanitizer::sanitize(str_repeat('a', 1000001));
    }

    public function testInputAtTheDefaultMaxLengthIsAccepted(): void
    {
        $input = str_repeat('a', 1000000);
        self::assertSame($input, Sanitizer::sanitize($input));
    }

    public function testTheLengthLimitErrorHasAStableCode(): void
    {
        try {
            Sanitizer::sanitize('abcd', null, 3);
            self::fail('expected a length error');
        } catch (HtmlSanitizerException $error) {
            self::assertSame('input_too_long', $error->errorCode());
            self::assertInstanceOf(\LengthException::class, $error);
        }
    }

    public function testThePolicyLimitIsUsedWhenNoExplicitLimitIsGiven(): void
    {
        $policy = Policy::default()->withMaxLength(3);
        self::assertSame('abc', Sanitizer::sanitize('abc', $policy));
        $this->expectException(\LengthException::class);
        Sanitizer::sanitize('abcd', $policy);
    }

    public function testAnExplicitLimitOverridesThePolicy(): void
    {
        self::assertSame('abcd', Sanitizer::sanitize('abcd', Policy::default()->withMaxLength(1), maxLength: 10));
    }

    public function testANegativeLimitIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Sanitizer::sanitize('a', null, -1);
    }

    public function testNestingWithinTheDepthLimitIsAccepted(): void
    {
        $input = str_repeat('<div>', 5) . 'x' . str_repeat('</div>', 5);
        self::assertSame($input, Sanitizer::sanitize($input, Policy::default()->withMaxDepth(5)));
    }

    public function testNestingBeyondTheDepthLimitIsRejected(): void
    {
        $input = str_repeat('<div>', 6) . 'x' . str_repeat('</div>', 6);
        $this->expectException(NestingTooDeepException::class);
        Sanitizer::sanitize($input, Policy::default()->withMaxDepth(5));
    }

    public function testTheDefaultDepthLimitStopsVeryDeepInput(): void
    {
        $this->expectException(NestingTooDeepException::class);
        Sanitizer::sanitize(str_repeat('<div>', 101));
    }
}
