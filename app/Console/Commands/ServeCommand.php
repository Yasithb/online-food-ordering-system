<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand as BaseServeCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Process\Process;

use function Illuminate\Support\php_binary;

/**
 * "php artisan serve" - extended to also start the SOAP server process.
 *
 * PHP's built-in development server answers one request at a time. While it
 * is busy rendering a page it cannot also answer the SOAP request that the
 * page itself sends, so the SOAP endpoint is hosted by a second PHP server
 * process (SOAP_SERVER_HOST:SOAP_SERVER_PORT, default 127.0.0.1:8001).
 *
 * Both processes run the same Laravel application; the website on port 8000
 * is the SOAP client and the process on port 8001 is the SOAP server.
 */
#[AsCommand(name: 'serve')]
class ServeCommand extends BaseServeCommand
{
    protected ?Process $soapServer = null;

    public function handle()
    {
        $this->startSoapServer();

        try {
            return parent::handle();
        } finally {
            $this->stopSoapServer();
        }
    }

    protected function startSoapServer(): void
    {
        $host = (string) config('soap.server.host');
        $port = (int) config('soap.server.port');

        if ($this->option('no-soap') || ! config('soap.server.autostart') || (int) $this->port() === $port) {
            return;
        }

        if ($this->isListening($host, $port)) {
            $this->components->info("SOAP server already running on [http://{$host}:{$port}].");

            return;
        }

        $this->soapServer = new Process(
            [php_binary(), '-S', "{$host}:{$port}", base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
            public_path(),
        );
        $this->soapServer->setTimeout(null);
        $this->soapServer->disableOutput();
        $this->soapServer->start();

        register_shutdown_function(fn () => $this->stopSoapServer());

        // Wait (up to ~5 seconds) until the SOAP server accepts connections.
        for ($attempt = 0; $attempt < 50 && $this->soapServer->isRunning(); $attempt++) {
            if ($this->isListening($host, $port)) {
                $this->components->info("SOAP server running on [http://{$host}:{$port}/soap/food-service?wsdl].");

                return;
            }
            usleep(100_000);
        }

        $this->components->error("The SOAP server could not be started on {$host}:{$port}. Is the port already in use?");
    }

    protected function stopSoapServer(): void
    {
        if ($this->soapServer?->isRunning()) {
            $this->soapServer->stop(1);
        }
    }

    protected function isListening(string $host, int $port): bool
    {
        $connection = @fsockopen($host, $port, $errorCode, $errorMessage, 0.3);

        if (is_resource($connection)) {
            fclose($connection);

            return true;
        }

        return false;
    }

    protected function getOptions()
    {
        return array_merge(parent::getOptions(), [
            ['no-soap', null, InputOption::VALUE_NONE, 'Do not start the SOAP server process'],
        ]);
    }
}
