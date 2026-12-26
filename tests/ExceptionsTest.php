<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\HtmlSanitizer\InputTooLongException;
use Trysac\HtmlSanitizer\InvalidPolicyException;
use Trysac\HtmlSanitizer\NestingTooDeepException;
use Trysac\HtmlSanitizer\SanitizationException;

/**
 * Tests of the exception classes and their stable codes.
 *
 * @internal
 */
final class ExceptionsTest extends TestCase
{
    public function testInvalidPolicyExceptionBoundsAndCleansTheExcerpt(): void
    {
        $error = InvalidPolicyException::because('bad value', str_repeat('x', 500));
        self::assertSame('invalid_policy', $error->errorCode());
        self::assertLessThan(200, strlen($error->getMessage()));
        $control = InvalidPolicyException::because('bad', 'a' . chr(0) . 'b' . chr(10));
        self::assertSame('bad: a?b?', $control->getMessage());
    }

    public function testInputTooLongException(): void
    {
        $error = InputTooLongException::exceeding(10);
        self::assertSame('input_too_long', $error->errorCode());
        self::assertSame('input is longer than 10 bytes', $error->getMessage());
    }

    public function testNestingTooDeepException(): void
    {
        $error = NestingTooDeepException::exceeding(5);
        self::assertSame('nesting_too_deep', $error->errorCode());
        self::assertSame('elements are nested deeper than 5 levels', $error->getMessage());
    }

    public function testSanitizationException(): void
    {
        $unstable = SanitizationException::unstable(8);
        self::assertSame('sanitization_failed', $unstable->errorCode());
        self::assertSame('output did not stabilise within 8 passes', $unstable->getMessage());
        self::assertSame('the parsed document has no body element', SanitizationException::missingBody()->getMessage());
    }
}
