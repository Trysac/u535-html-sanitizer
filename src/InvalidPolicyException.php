<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer;

/**
 * Thrown when a policy is asked to allow something that can never be allowed, or is given a malformed name or limit.
 */
final class InvalidPolicyException extends \InvalidArgumentException implements HtmlSanitizerException
{
    /** The stable error code of this exception. */
    public const CODE = 'invalid_policy';

    /**
     * Builds the exception with a short reason and an excerpt of the offending value.
     *
     * @param string $reason a short description of what is wrong
     * @param string $value the offending value, cut to 40 bytes and reduced to printable ASCII
     */
    public static function because(string $reason, string $value): self
    {
        return new self($reason . ': ' . self::excerpt($value));
    }

    /**
     * Returns the stable machine-readable error code.
     *
     * @return non-empty-string the constant code "invalid_policy"
     */
    public function errorCode(): string
    {
        return self::CODE;
    }

    private static function excerpt(string $value): string
    {
        $printable = preg_replace('/[^\x20-\x7E]/', '?', substr($value, 0, 40));

        return $printable ?? '';
    }
}
