<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer;

/**
 * Thrown when the parsed fragment nests elements deeper than the policy allows.
 */
final class NestingTooDeepException extends \LengthException implements HtmlSanitizerException
{
    /** The stable error code of this exception. */
    public const CODE = 'nesting_too_deep';

    /**
     * Builds the exception for the given limit.
     *
     * @param int $limit the maximum accepted element depth
     */
    public static function exceeding(int $limit): self
    {
        return new self('elements are nested deeper than ' . $limit . ' levels');
    }

    /**
     * Returns the stable machine-readable error code.
     *
     * @return non-empty-string the constant code "nesting_too_deep"
     */
    public function errorCode(): string
    {
        return self::CODE;
    }
}
