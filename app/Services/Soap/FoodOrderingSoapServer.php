<?php

namespace App\Services\Soap;

use App\Services\Soap\Handlers\FoodServiceHandler;
use App\Services\Soap\Support\InvalidSoapRequest;
use App\Services\Soap\Support\SoapRequestValidator;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Log;
use SoapServer;
use Throwable;

/**
 * Wraps PHP's native SoapServer.
 *
 * Takes the raw SOAP request XML, lets SoapServer decode it according to the
 * WSDL and dispatch it to FoodServiceHandler, and returns the SOAP response
 * XML (a normal response or a SOAP Fault envelope).
 */
class FoodOrderingSoapServer
{
    public function __construct(
        private readonly Container $container,
        private readonly SoapRequestValidator $validator,
    ) {}

    public function handle(string $requestXml): string
    {
        try {
            $this->validator->validate($requestXml);
        } catch (InvalidSoapRequest $e) {
            return $this->fault($e->faultCode, $e->getMessage(), 'VALIDATION');
        }

        ob_start();

        try {
            $server = new SoapServer(config('soap.wsdl_path'), [
                'soap_version' => SOAP_1_1,
                'encoding' => 'UTF-8',
                'cache_wsdl' => WSDL_CACHE_NONE,
                'features' => SOAP_SINGLE_ELEMENT_ARRAYS,
                'send_errors' => false,   // never leak PHP error messages to callers
            ]);

            // A fresh handler (and access guard) for every request.
            $server->setObject($this->container->make(FoodServiceHandler::class));
            $server->handle($requestXml);

            $responseXml = (string) ob_get_contents();
        } catch (Throwable $e) {
            Log::error('SOAP server error: '.$e->getMessage(), ['exception' => $e]);
            $responseXml = '';
        } finally {
            ob_end_clean();
        }

        return $responseXml !== ''
            ? $responseXml
            : $this->fault('Server', 'The service could not process the request. Please try again later.', 'SERVER_ERROR');
    }

    public function isFault(string $responseXml): bool
    {
        return str_contains($responseXml, ':Fault>');
    }

    /** Build a SOAP 1.1 Fault envelope (same shape as the faults SoapServer produces). */
    private function fault(string $faultCode, string $message, string $errorCode): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'."\n".
            '<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault>'.
            '<faultcode>SOAP-ENV:'.$faultCode.'</faultcode>'.
            '<faultstring>'.htmlspecialchars($message, ENT_XML1).'</faultstring>'.
            '<detail><errorCode>'.$errorCode.'</errorCode></detail>'.
            '</SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>'."\n";
    }
}
