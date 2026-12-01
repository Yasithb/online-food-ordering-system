<?php

namespace Tests;

use App\Models\Cart;
use App\Models\FoodItem;
use App\Models\User;
use App\Services\Soap\Clients\FoodServiceClient;
use App\Services\Soap\Clients\SoapClientFactory;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\InProcessSoapClientFactory;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Route SOAP requests straight into the SoapServer (no web server needed).
        $this->app->bind(SoapClientFactory::class, InProcessSoapClientFactory::class);
    }

    protected function soap(): FoodServiceClient
    {
        return $this->app->make(FoodServiceClient::class);
    }

    protected function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    protected function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create($attributes);
    }

    /** Put food straight into a customer's cart (test set-up only). */
    protected function addToCart(User $customer, FoodItem $food, int $quantity = 1): void
    {
        Cart::firstOrCreate(['user_id' => $customer->id])
            ->items()->create(['food_item_id' => $food->id, 'quantity' => $quantity]);
    }

    /** POST a raw SOAP envelope to the HTTP endpoint, exactly like an external SOAP client would. */
    protected function postSoap(string $body, string $header = '')
    {
        $envelope = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:online-food-ordering">'
            .($header !== '' ? "<soapenv:Header>{$header}</soapenv:Header>" : '')
            ."<soapenv:Body>{$body}</soapenv:Body></soapenv:Envelope>";

        return $this->call('POST', '/soap/food-service', [], [], [], ['CONTENT_TYPE' => 'text/xml; charset=utf-8'], $envelope);
    }
}
