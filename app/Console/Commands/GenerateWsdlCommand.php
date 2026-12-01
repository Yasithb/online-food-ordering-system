<?php

namespace App\Console\Commands;

use App\Services\Soap\Contract\ServiceContract;
use App\Services\Soap\Contract\WsdlGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateWsdlCommand extends Command
{
    protected $signature = 'soap:generate-wsdl';

    protected $description = 'Generate public/wsdl/food-service.wsdl from the SOAP service contract';

    public function handle(WsdlGenerator $generator): int
    {
        $path = config('soap.wsdl_path');

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $generator->generate());

        $this->components->info(sprintf(
            'WSDL written to %s (%d operations, endpoint %s).',
            str_replace(base_path().DIRECTORY_SEPARATOR, '', $path),
            count(ServiceContract::operations()),
            config('soap.endpoint')
        ));

        return self::SUCCESS;
    }
}
