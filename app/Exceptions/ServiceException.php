<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A business-rule failure raised by the service layer.
 *
 * The SOAP handler converts these into SOAP Faults: the message becomes the
 * <faultstring> and the error code is placed in <detail><errorCode>.
 */
class ServiceException extends RuntimeException
{
    public const VALIDATION = 'VALIDATION';

    public const NOT_FOUND = 'NOT_FOUND';

    public const UNAUTHORIZED = 'UNAUTHORIZED';

    public const FORBIDDEN = 'FORBIDDEN';

    public const CONFLICT = 'CONFLICT';

    public function __construct(string $message, public readonly string $errorCode = self::VALIDATION)
    {
        parent::__construct($message);
    }

    public static function validation(string $message): self
    {
        return new self($message, self::VALIDATION);
    }

    public static function notFound(string $message): self
    {
        return new self($message, self::NOT_FOUND);
    }

    public static function unauthorized(string $message): self
    {
        return new self($message, self::UNAUTHORIZED);
    }

    public static function forbidden(string $message): self
    {
        return new self($message, self::FORBIDDEN);
    }

    public static function conflict(string $message): self
    {
        return new self($message, self::CONFLICT);
    }
}
