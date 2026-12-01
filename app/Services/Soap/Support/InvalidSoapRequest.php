<?php

namespace App\Services\Soap\Support;

use RuntimeException;

/** The incoming message is not a SOAP request this service can process. */
class InvalidSoapRequest extends RuntimeException
{
    public function __construct(string $message, public readonly string $faultCode = 'Client')
    {
        parent::__construct($message);
    }
}
