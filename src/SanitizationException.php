<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer;

/**
 * Thrown when the sanitizer cannot produce a trustworthy result (fail closed).
 */
final class SanitizationException extends \RuntimeException implements HtmlSanitizerException
{
    /** The stable error code of this exception. */
    public const CODE = 'sanitization_failed';

    /**
     * Builds the exception for output that did not reach a fixed point.
     *
     * @param int $passes the number of passes that were tried
     */
    public static function unstable(int $passes): self
    {
        return new self('output did not stabilise within ' . $passes . ' passes');
    }

    /**
     * Builds the exception for a parsed document without a body element.
     */
    public static function missingBody(): self
    {
        return new self('the parsed document has no body element');
    }

    /**
     * Returns the stable machine-readable error code.
     *
     * @return non-empty-string the constant code "sanitization_failed"
     */
    public function errorCode(): string
    {
        return self::CODE;
    }
}
