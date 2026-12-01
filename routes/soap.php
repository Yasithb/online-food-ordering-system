<?php

use App\Http\Controllers\Soap\SoapEndpointController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SOAP server routes
|--------------------------------------------------------------------------
| Registered in bootstrap/app.php WITHOUT the "web" middleware group: SOAP
| calls are stateless machine-to-machine requests, so there is no session,
| cookie or CSRF token. Access control is done inside the SOAP layer
| (AuthHeader + SoapAccessGuard).
*/

Route::get('/soap/food-service', [SoapEndpointController::class, 'wsdl'])->name('soap.wsdl');
Route::post('/soap/food-service', [SoapEndpointController::class, 'handle'])->name('soap.endpoint');
