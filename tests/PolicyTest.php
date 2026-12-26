<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\HtmlSanitizer\InvalidPolicyException;
use Trysac\HtmlSanitizer\Policy;

/**
 * Tests of the Policy value object.
 *
 * @internal
 */
final class PolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function forbiddenElements(): iterable
    {
        return [
            'script' => ['script'],
            'style' => ['style'],
            'iframe' => ['iframe'],
            'object' => ['object'],
            'template' => ['template'],
            'svg' => ['svg'],
            'math' => ['math'],
            'upper case' => ['SCRIPT'],
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function forbiddenAttributes(): iterable
    {
        return [
            'onclick' => ['onclick'],
            'upper case onerror' => ['ONERROR'],
            'onload' => ['onload'],
            'on alone' => ['on'],
            'style' => ['style'],
            'srcdoc' => ['srcdoc'],
            'srcset' => ['srcset'],
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedNames(): iterable
    {
        return [
            'empty' => [''],
            'space' => ['a b'],
            'trailing new line' => ['p' . chr(10)],
            'leading digit' => ['1p'],
            'too long' => [str_repeat('a', 65)],
            'bracket' => ['p>'],
            'quote' => ['p"'],
        ];
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function urls(): iterable
    {
        return [
            'http' => ['http://example.com/', true],
            'https' => ['https://example.com/x?y=1', true],
            'mailto' => ['mailto:someone@example.org', true],
            'absolute path' => ['/relative', true],
            'relative path' => ['relative/path', true],
            'query' => ['?q=1', true],
            'fragment' => ['#frag', true],
            'empty' => ['', true],
            'colon after slash' => ['a/b:c', true],
            'javascript' => ['javascript:alert(1)', false],
            'mixed case' => ['JavaScript:alert(1)', false],
            'tab inside' => ['java' . chr(9) . 'script:alert(1)', false],
            'new line inside' => ['java' . chr(10) . 'script:alert(1)', false],
            'carriage return inside' => ['java' . chr(13) . 'script:alert(1)', false],
            'control character inside' => ['java' . chr(1) . 'script:alert(1)', false],
            'leading control character' => [chr(1) . 'javascript:alert(1)', false],
            'leading space' => [' javascript:alert(1)', false],
            'zero width space inside' => ['jav' . chr(0xE2) . chr(0x80) . chr(0x8B) . 'ascript:alert(1)', false],
            'vbscript' => ['vbscript:msgbox(1)', false],
            'data' => ['data:text/html,x', false],
            'ftp' => ['ftp://example.com/', false],
            'invalid utf-8' => [chr(255) . '/x', false],
        ];
    }

    #[DataProvider('forbiddenElements')]
    public function testAllowRejectsForbiddenElements(string $element): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Policy::default()->allow($element);
    }

    #[DataProvider('forbiddenAttributes')]
    public function testAllowRejectsForbiddenAttributes(string $attribute): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Policy::default()->allow('p', [$attribute]);
    }

    #[DataProvider('forbiddenAttributes')]
    public function testGlobalAttributesRejectForbiddenAttributes(string $attribute): void
    {
        $this->expectException(InvalidPolicyException::class);
        Policy::default()->allowGlobalAttributes([$attribute]);
    }

    #[DataProvider('malformedNames')]
    public function testAllowRejectsMalformedElementNames(string $name): void
    {
        $this->expectException(InvalidPolicyException::class);
        Policy::default()->allow($name);
    }

    #[DataProvider('malformedNames')]
    public function testAllowRejectsMalformedAttributeNames(string $name): void
    {
        $this->expectException(InvalidPolicyException::class);
        Policy::default()->allow('p', [$name]);
    }

    #[DataProvider('malformedNames')]
    public function testDisallowRejectsMalformedNames(string $name): void
    {
        $this->expectException(InvalidPolicyException::class);
        Policy::default()->disallow($name);
    }

    public function testNoOnStarAttributeCanBeAllowed(): void
    {
        // Acceptance: an attribute that starts with on* is refused.
        foreach (['onclick', 'onerror', 'onmouseover', 'onanything'] as $attribute) {
            try {
                Policy::default()->allow('p', [$attribute]);
                self::fail('on* attribute was accepted: ' . $attribute);
            } catch (\InvalidArgumentException) {
                self::assertFalse(Policy::default()->isAttributeAllowed('p', $attribute));
            }
        }
    }

    public function testPolicyErrorsCarryAStableCode(): void
    {
        try {
            Policy::default()->allow('script');
            self::fail('expected a policy error');
        } catch (InvalidPolicyException $error) {
            self::assertSame('invalid_policy', $error->errorCode());
            self::assertLessThan(200, strlen($error->getMessage()));
        }
    }

    public function testAllowReturnsANewPolicyAndKeepsTheOriginal(): void
    {
        $original = Policy::default();
        $extended = $original->allow('img', ['src', 'alt']);
        self::assertNotSame($original, $extended);
        self::assertFalse($original->isElementAllowed('img'));
        self::assertTrue($extended->isElementAllowed('img'));
        self::assertTrue($extended->isAttributeAllowed('img', 'src'));
        self::assertTrue($extended->isAttributeAllowed('img', 'alt'));
        self::assertFalse($extended->isAttributeAllowed('img', 'width'));
        self::assertFalse($original->isAttributeAllowed('img', 'src'));
    }

    public function testAllowNormalisesCaseAndMergesAttributes(): void
    {
        $policy = Policy::default()->allow('A', ['REL']);
        self::assertTrue($policy->isAttributeAllowed('a', 'rel'));
        self::assertTrue($policy->isAttributeAllowed('a', 'href'));
        self::assertTrue($policy->isElementAllowed('A'));
    }

    public function testDisallowRemovesTheElement(): void
    {
        $original = Policy::default();
        $reduced = $original->disallow('A');
        self::assertFalse($reduced->isElementAllowed('a'));
        self::assertTrue($original->isElementAllowed('a'));
    }

    public function testGlobalAttributesAreAllowedOnEveryElement(): void
    {
        $policy = Policy::empty()->allow('p')->allowGlobalAttributes(['ID']);
        self::assertTrue($policy->isAttributeAllowed('p', 'id'));
        self::assertFalse($policy->isAttributeAllowed('p', 'class'));
    }

    public function testTheDefaultPolicyShape(): void
    {
        $policy = Policy::default();
        self::assertTrue($policy->isElementAllowed('p'));
        self::assertTrue($policy->isElementAllowed('table'));
        self::assertFalse($policy->isElementAllowed('script'));
        self::assertFalse($policy->isElementAllowed('img'));
        self::assertTrue($policy->isAttributeAllowed('p', 'title'));
        self::assertFalse($policy->isAttributeAllowed('p', 'onclick'));
        self::assertSame(['http', 'https', 'mailto'], $policy->schemes());
        self::assertSame(1000000, $policy->maxLength());
        self::assertSame(100, $policy->maxDepth());
        self::assertContains('blockquote', $policy->elements());
    }

    public function testTheEmptyPolicyAllowsNothing(): void
    {
        self::assertSame([], Policy::empty()->elements());
    }

    public function testElementsAreSorted(): void
    {
        $names = Policy::default()->elements();
        $sorted = $names;
        sort($sorted);
        self::assertSame($sorted, $names);
    }

    #[DataProvider('urls')]
    public function testUrlCheck(string $url, bool $want): void
    {
        self::assertSame($want, Policy::default()->isUrlAllowed($url));
    }

    public function testWithSchemesReplacesTheSchemeList(): void
    {
        $policy = Policy::default()->withSchemes(['HTTPS', 'https', 'tel']);
        self::assertSame(['https', 'tel'], $policy->schemes());
        self::assertFalse($policy->isUrlAllowed('http://example.com/'));
        self::assertTrue($policy->isUrlAllowed('tel:+100'));
        self::assertTrue(Policy::default()->isUrlAllowed('http://example.com/'));
    }

    public function testWithSchemesAcceptsAnEmptyList(): void
    {
        $policy = Policy::default()->withSchemes([]);
        self::assertFalse($policy->isUrlAllowed('https://example.com/'));
        self::assertTrue($policy->isUrlAllowed('/relative'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badSchemes(): iterable
    {
        return [
            'javascript' => ['javascript'],
            'vbscript' => ['VBScript'],
            'data' => ['data'],
            'space' => ['ht tp'],
            'empty' => [''],
            'digit first' => ['1http'],
            'trailing new line' => ['http' . chr(10)],
        ];
    }

    #[DataProvider('badSchemes')]
    public function testWithSchemesRejectsBadSchemes(string $scheme): void
    {
        $this->expectException(InvalidPolicyException::class);
        Policy::default()->withSchemes([$scheme]);
    }

    public function testLimits(): void
    {
        $policy = Policy::default()->withMaxLength(0)->withMaxDepth(1);
        self::assertSame(0, $policy->maxLength());
        self::assertSame(1, $policy->maxDepth());
        self::assertSame(1000000, Policy::default()->maxLength());
    }

    public function testNegativeMaxLengthIsRejected(): void
    {
        $this->expectException(InvalidPolicyException::class);
        Policy::default()->withMaxLength(-1);
    }

    public function testZeroMaxDepthIsRejected(): void
    {
        $this->expectException(InvalidPolicyException::class);
        Policy::default()->withMaxDepth(0);
    }

    public function testUrlAttributesAndRemovedElements(): void
    {
        $policy = Policy::default();
        self::assertTrue($policy->isUrlAttribute('HREF'));
        self::assertTrue($policy->isUrlAttribute('src'));
        self::assertFalse($policy->isUrlAttribute('title'));
        self::assertTrue($policy->removesContent('SCRIPT'));
        self::assertTrue($policy->removesContent('svg'));
        self::assertFalse($policy->removesContent('foo'));
    }
}
