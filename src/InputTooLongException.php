<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer;

/**
 * Thrown when the input is longer than the configured maximum length in bytes.
 */
final class InputTooLongException extends \LengthException implements HtmlSanitizerException
{
    /** The stable error code of this exception. */
    public const CODE = 'input_too_long';

    /**
     * Builds the exception for the given limit.
     *
     * @param int $limit the maximum accepted input size in bytes
     */
    public static function exceeding(int $limit): self
    {
        return new self('input is longer than ' . $limit . ' bytes');
    }

    /**
     * Returns the stable machine-readable error code.
     *
     * @return non-empty-string the constant code "input_too_long"
     */
    public function errorCode(): string
    {
        return self::CODE;
    }
}
