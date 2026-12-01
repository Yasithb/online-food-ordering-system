<?php

namespace App\Http\Controllers\Soap;

use App\Exceptions\SoapServiceException;
use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use App\Services\Soap\Contract\ServiceContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "SOAP Console" - a demonstration page that sends a real SOAP request for
 * one of the public catalogue operations and shows the exact request and
 * response XML that travelled between the SoapClient and the SoapServer.
 */
class SoapConsoleController extends Controller
{
    /** Public operations that can be tried from the console: operation => parameter. */
    private const OPERATIONS = [
        'getFoodById' => ['name' => 'foodId', 'type' => 'number', 'default' => '1'],
        'getFoodItems' => null,
        'getCategories' => null,
        'getFoodByCategory' => ['name' => 'categoryId', 'type' => 'number', 'default' => '1'],
        'searchFood' => ['name' => 'keyword', 'type' => 'text', 'default' => 'kottu'],
    ];

    public function index(FoodServiceClient $soap): View
    {
        return view('soap.console', [
            'operations' => self::OPERATIONS,
            'functions' => $soap->functions(),          // SoapClient::__getFunctions()
            'types' => $soap->types(),                  // SoapClient::__getTypes()
            'contract' => ServiceContract::operations(),
        ]);
    }

    public function run(Request $request, FoodServiceClient $soap): JsonResponse
    {
        $data = $request->validate([
            'operation' => ['required', Rule::in(array_keys(self::OPERATIONS))],
            'value' => 'nullable|string|max:100',
        ]);

        $parameter = self::OPERATIONS[$data['operation']];
        $arguments = [];
        if ($parameter) {
            $value = (string) ($data['value'] ?? '');
            $arguments[] = $parameter['type'] === 'number' ? (int) $value : $value;
        }

        try {
            $result = $soap->call($data['operation'], $arguments);
            $summary = array_is_list($result) ? count($result).' record(s) returned' : '1 record returned';
            $fault = null;
        } catch (SoapServiceException $e) {
            if ($e->is(SoapServiceException::UNAVAILABLE)) {
                throw $e;
            }
            $summary = 'SOAP Fault';
            $fault = ['code' => $e->errorCode, 'message' => $e->getMessage()];
        }

        $exchange = $soap->lastExchange();

        return response()->json([
            'operation' => $data['operation'],
            'endpoint' => config('soap.endpoint'),
            'soapAction' => config('soap.namespace').'#'.$data['operation'],
            'summary' => $summary,
            'fault' => $fault,
            'durationMs' => $exchange['durationMs'],
            'request' => pretty_xml($exchange['request']),
            'response' => pretty_xml($exchange['response']),
        ]);
    }
}
