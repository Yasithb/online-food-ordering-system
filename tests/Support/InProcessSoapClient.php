<?php

namespace Tests\Support;

use App\Services\Soap\FoodOrderingSoapServer;
use SoapClient;

/**
 * A real SoapClient whose transport is replaced for tests.
 *
 * SoapClient still reads the WSDL and builds the genuine SOAP request XML,
 * but instead of sending it over HTTP the XML is handed straight to the real
 * SoapServer (which uses the test database). The SOAP response XML is then
 * parsed by SoapClient as usual. Nothing is mocked - only the network hop
 * is skipped, so the tests need no running web server.
 */
class InProcessSoapClient extends SoapClient
{
    public function __doRequest(
        string $request,
        string $location,
        string $action,
        int $version,
        bool $oneWay = false,
        ?string $uriParserClass = null,
    ): ?string {
        return app(FoodOrderingSoapServer::class)->handle($request);
    }
}
