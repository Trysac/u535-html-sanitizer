<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer;

/**
 * Marker interface implemented by every exception this library throws.
 */
interface HtmlSanitizerException extends \Throwable
{
    /**
     * Returns the stable machine-readable error code.
     *
     * @return non-empty-string the error code, for example "invalid_policy"
     */
    public function errorCode(): string;
}
