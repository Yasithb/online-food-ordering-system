<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SOAP service contract
    |--------------------------------------------------------------------------
    | The WSDL file is generated from App\Services\Soap\Contract\ServiceContract
    | with "php artisan soap:generate-wsdl" and loaded by the SoapServer.
    */
    'namespace' => 'urn:online-food-ordering',
    'service_name' => 'FoodOrderingService',
    'wsdl_path' => public_path('wsdl/food-service.wsdl'),

    /*
    |--------------------------------------------------------------------------
    | SOAP client (the Laravel website)
    |--------------------------------------------------------------------------
    | endpoint : URL every SOAP request is POSTed to.
    | wsdl_url : where the SoapClient downloads the service description from.
    | api_key  : shared secret sent in the <AuthHeader> SOAP header. The server
    |            only runs protected operations for callers that know it.
    */
    'endpoint' => env('SOAP_ENDPOINT', 'http://127.0.0.1:8001/soap/food-service'),
    'wsdl_url' => env('SOAP_WSDL_URL') ?: env('SOAP_ENDPOINT', 'http://127.0.0.1:8001/soap/food-service').'?wsdl',
    'api_key' => env('SOAP_API_KEY'),
    'timeout' => (int) env('SOAP_TIMEOUT', 15),
    'wsdl_cache' => (bool) env('SOAP_WSDL_CACHE', false),

    // Show the "SOAP activity" inspector on every page (demonstration aid).
    'debug_panel' => (bool) env('SOAP_DEBUG_PANEL', false),

    /*
    |--------------------------------------------------------------------------
    | SOAP server process
    |--------------------------------------------------------------------------
    | PHP's built-in web server handles one request at a time, so the website
    | cannot call a SOAP endpoint hosted by the very same process. For that
    | reason "php artisan serve" also starts a second PHP server process that
    | hosts the SOAP endpoint on this host/port.
    */
    'server' => [
        'host' => env('SOAP_SERVER_HOST', '127.0.0.1'),
        'port' => (int) env('SOAP_SERVER_PORT', 8001),
        'autostart' => (bool) env('SOAP_SERVER_AUTOSTART', true),
    ],

];
