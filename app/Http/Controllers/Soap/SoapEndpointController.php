<?php

namespace App\Http\Controllers\Soap;

use App\Http\Controllers\Controller;
use App\Services\Soap\Contract\WsdlGenerator;
use App\Services\Soap\FoodOrderingSoapServer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The HTTP side of the SOAP server.
 *
 *   GET  /soap/food-service?wsdl   -> the WSDL document
 *   POST /soap/food-service        -> a SOAP request, answered with a SOAP response
 */
class SoapEndpointController extends Controller
{
    /** Serve the WSDL with <soap:address> pointing at the configured endpoint. */
    public function wsdl(Request $request, WsdlGenerator $generator): Response
    {
        if (! $request->has('wsdl')) {
            return response(
                "Online Food Ordering SOAP service.\nWSDL: ".config('soap.endpoint')."?wsdl\nSend SOAP 1.1 requests with HTTP POST.\n",
                200, ['Content-Type' => 'text/plain; charset=utf-8']
            );
        }

        $wsdl = file_get_contents(config('soap.wsdl_path'));
        $address = htmlspecialchars(config('soap.endpoint'), ENT_XML1 | ENT_QUOTES);
        $wsdl = preg_replace('/(<soap:address location=")[^"]*(")/', '${1}'.$address.'${2}', $wsdl);

        return response($wsdl, 200, ['Content-Type' => 'text/xml; charset=utf-8']);
    }

    public function handle(Request $request, FoodOrderingSoapServer $server): Response
    {
        $responseXml = $server->handle($request->getContent());

        // SOAP 1.1 over HTTP: faults are returned with status 500.
        return response($responseXml, $server->isFault($responseXml) ? 500 : 200, [
            'Content-Type' => 'text/xml; charset=utf-8',
        ]);
    }
}
