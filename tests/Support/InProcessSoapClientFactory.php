<?php

namespace Tests\Support;

use App\Services\Soap\Clients\SoapClientFactory;
use SoapClient;

class InProcessSoapClientFactory extends SoapClientFactory
{
    public function make(): SoapClient
    {
        return new InProcessSoapClient(config('soap.wsdl_path'), $this->options());
    }
}
