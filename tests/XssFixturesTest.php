<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\HtmlSanitizer\Sanitizer;

/**
 * Runs the XSS payload fixture through the sanitizer with the default policy.
 *
 * @internal
 */
final class XssFixturesTest extends TestCase
{
    /**
     * Loads the fixture file.
     *
     * @return array<string, array{string, string}> source and payload by case name
     */
    public static function payloads(): array
    {
        $lines = file(__DIR__ . '/fixtures/xss-payloads.txt', FILE_IGNORE_NEW_LINES);
        if (false === $lines) {
            throw new \LogicException('the XSS payload fixture is missing');
        }
        $tokens = ['{TAB}' => chr(9), '{LF}' => chr(10), '{CR}' => chr(13), '{NUL}' => chr(0)];
        $cases = [];
        foreach ($lines as $number => $line) {
            $line = rtrim($line, chr(13));
            if ('' === trim($line) || str_starts_with($line, '#')) {
                continue;
            }
            $parts = explode(' ::: ', $line, 2);
            if (2 !== count($parts)) {
                throw new \LogicException('malformed fixture line ' . ($number + 1));
            }
            $cases['line ' . ($number + 1) . ': ' . $parts[0]] = [$parts[0], strtr($parts[1], $tokens)];
        }

        return $cases;
    }

    public function testTheFixtureHoldsAtLeastSixtyDistinctPayloadsWithSources(): void
    {
        $cases = self::payloads();
        self::assertGreaterThanOrEqual(60, count($cases));
        $distinct = [];
        foreach ($cases as [$source, $payload]) {
            self::assertNotSame('', trim($source));
            $distinct[$payload] = true;
        }
        self::assertCount(count($cases), $distinct);
    }

    #[DataProvider('payloads')]
    public function testSanitizedPayloadIsInert(string $source, string $payload): void
    {
        $output = Sanitizer::sanitize($payload);
        self::assertSame([], OutputInspector::violations($output), $source);
        self::assertStringNotContainsStringIgnoringCase('<script', $output);
    }

    #[DataProvider('payloads')]
    public function testSanitizedPayloadIsIdempotent(string $source, string $payload): void
    {
        $once = Sanitizer::sanitize($payload);
        self::assertSame($once, Sanitizer::sanitize($once), $source);
    }
}
