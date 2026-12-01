<?php

namespace App\Exceptions;

use RuntimeException;
use SoapFault;

/**
 * Raised by the SOAP client when a call fails: either the server answered
 * with a SOAP Fault, or the SOAP server could not be reached at all.
 *
 * bootstrap/app.php turns it into the right response for the browser
 * (validation message, 403, 404 or the "service unavailable" page).
 */
class SoapServiceException extends RuntimeException
{
    public const UNAVAILABLE = 'UNAVAILABLE';

    public const SERVER_ERROR = 'SERVER_ERROR';

    public function __construct(string $message, public readonly string $errorCode, ?SoapFault $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function fromFault(SoapFault $fault): self
    {
        $faultCode = (string) ($fault->faultcode ?? '');
        $detail = $fault->detail ?? null;
        $errorCode = is_object($detail) ? ($detail->errorCode ?? null) : (is_array($detail) ? ($detail['errorCode'] ?? null) : null);

        // Transport-level problems (connection refused, WSDL not loadable, timeout).
        if (in_array($faultCode, ['HTTP', 'WSDL'], true)) {
            return new self('The food ordering service is not reachable right now.', self::UNAVAILABLE, $fault);
        }

        if (! is_string($errorCode) || $errorCode === '') {
            $errorCode = str_contains($faultCode, 'Client') ? ServiceException::VALIDATION : self::SERVER_ERROR;
        }

        return new self($fault->getMessage(), $errorCode, $fault);
    }

    public function is(string ...$codes): bool
    {
        return in_array($this->errorCode, $codes, true);
    }

    /** Problems the user can fix by changing what they submitted. */
    public function isUserError(): bool
    {
        return $this->is(ServiceException::VALIDATION, ServiceException::CONFLICT);
    }

    public function httpStatus(): int
    {
        return match ($this->errorCode) {
            ServiceException::VALIDATION => 422,
            ServiceException::CONFLICT => 409,
            ServiceException::NOT_FOUND => 404,
            ServiceException::UNAUTHORIZED => 401,
            ServiceException::FORBIDDEN => 403,
            self::UNAVAILABLE => 503,
            default => 500,
        };
    }
}
