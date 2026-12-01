<?php

namespace App\Console\Commands;

use App\Exceptions\SoapServiceException;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Console\Command;

/**
 * Demonstrates the SOAP client from the terminal:
 *
 *   php artisan soap:demo            getFoodById(1)
 *   php artisan soap:demo 5          getFoodById(5)
 *   php artisan soap:demo 9999       shows a SOAP Fault
 *   php artisan soap:demo --contract lists the operations and types of the WSDL
 *
 * The SOAP server must be running ("php artisan serve").
 */
class SoapDemoCommand extends Command
{
    protected $signature = 'soap:demo {foodId=1 : ID of the food item to request} {--contract : Show the operations and types described by the WSDL}';

    protected $description = 'Call the SOAP service with the SOAP client and print the request/response XML';

    public function handle(FoodServiceClient $soap): int
    {
        $this->components->twoColumnDetail('WSDL', config('soap.wsdl_url'));
        $this->components->twoColumnDetail('Endpoint', config('soap.endpoint'));

        try {
            if ($this->option('contract')) {
                $this->newLine();
                $this->components->info('SoapClient::__getFunctions()');
                $this->line(implode(PHP_EOL, $soap->functions()));
                $this->newLine();
                $this->components->info('SoapClient::__getTypes()');
                $this->line(implode(PHP_EOL.PHP_EOL, $soap->types()));

                return self::SUCCESS;
            }

            $this->components->twoColumnDetail('Operations in WSDL', (string) count($soap->functions()));

            try {
                $food = $soap->getFoodById((int) $this->argument('foodId'));
            } catch (SoapServiceException $e) {
                if ($e->is(SoapServiceException::UNAVAILABLE)) {
                    throw $e;
                }
                $this->printExchange($soap);
                $this->components->warn("SOAP Fault [{$e->errorCode}]: {$e->getMessage()}");

                return self::SUCCESS;
            }
        } catch (SoapServiceException $e) {
            $this->components->error($e->getMessage().' Start it with "php artisan serve".');

            return self::FAILURE;
        }

        $this->printExchange($soap);
        $this->components->info('Result returned to Laravel as a PHP array');
        $this->table(['Field', 'Value'], collect($food)->map(
            fn ($value, $field) => [$field, is_bool($value) ? ($value ? 'true' : 'false') : (string) $value]
        )->values());

        return self::SUCCESS;
    }

    private function printExchange(FoodServiceClient $soap): void
    {
        $exchange = $soap->lastExchange();

        $this->newLine();
        $this->components->info("SOAP request ({$exchange['operation']})");
        $this->line(pretty_xml($exchange['request']));
        $this->newLine();
        $this->components->info("SOAP response ({$exchange['durationMs']} ms)");
        $this->line(pretty_xml($exchange['response']));
        $this->newLine();
    }
}
