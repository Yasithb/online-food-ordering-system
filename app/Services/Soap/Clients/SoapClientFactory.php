<?php

namespace App\Services\Soap\Clients;

use SoapClient;

/**
 * Creates the native PHP SoapClient used by the website.
 *
 * The client downloads the WSDL from the SOAP server and sends every request
 * over HTTP to the configured endpoint.
 */
class SoapClientFactory
{
    public function make(): SoapClient
    {
        ini_set('default_socket_timeout', (string) config('soap.timeout'));

        return new SoapClient(config('soap.wsdl_url'), $this->options());
    }

    protected function options(): array
    {
        return [
            'soap_version' => SOAP_1_1,
            'location' => config('soap.endpoint'),
            'encoding' => 'UTF-8',
            'exceptions' => true,                      // throw SoapFault instead of returning it
            'trace' => true,                           // keep the last request/response XML
            'connection_timeout' => config('soap.timeout'),
            'cache_wsdl' => config('soap.wsdl_cache') ? WSDL_CACHE_BOTH : WSDL_CACHE_NONE,
            'features' => SOAP_SINGLE_ELEMENT_ARRAYS,  // a list with one item is still a list
            'user_agent' => 'FoodHub-Laravel-SoapClient',
        ];
    }
}
