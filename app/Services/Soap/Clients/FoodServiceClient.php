<?php

namespace App\Services\Soap\Clients;

use App\Exceptions\SoapServiceException;
use App\Services\Soap\Support\SoapResponseNormalizer;
use Illuminate\Support\Facades\Auth;
use SoapClient;
use SoapFault;
use SoapHeader;
use Throwable;

/**
 * The SOAP client used by every Laravel controller.
 *
 * Controllers never query the food/cart/order tables themselves. They call a
 * method here; the method sends a SOAP request to the SOAP server and returns
 * the SOAP response as plain PHP arrays.
 *
 * Method names and parameters mirror the WSDL operations one-to-one.
 */
class FoodServiceClient
{
    private ?SoapClient $client = null;

    /** @var list<array{operation: string, request: string, response: string, durationMs: float, fault: bool}> */
    private array $exchanges = [];

    public function __construct(private readonly SoapClientFactory $factory) {}

    // ---- Food -----------------------------------------------------------

    public function getFoodItems(): array
    {
        return $this->call('getFoodItems');
    }

    public function getFoodById(int $foodId): array
    {
        return $this->call('getFoodById', [$foodId]);
    }

    public function getFoodByCategory(int $categoryId): array
    {
        return $this->call('getFoodByCategory', [$categoryId]);
    }

    public function searchFood(string $keyword): array
    {
        return $this->call('searchFood', [$keyword]);
    }

    public function getCategories(): array
    {
        return $this->call('getCategories');
    }

    // ---- Customer -------------------------------------------------------

    public function registerCustomer(string $name, string $email, string $phone, string $password): array
    {
        return $this->call('registerCustomer', [$name, $email, $phone, $password]);
    }

    public function loginCustomer(string $email, string $password): array
    {
        return $this->call('loginCustomer', [$email, $password]);
    }

    public function getCustomerProfile(int $customerId): array
    {
        return $this->call('getCustomerProfile', [$customerId]);
    }

    /** @param array{name: string, email: string, phone: string} $customerData */
    public function updateCustomerProfile(int $customerId, array $customerData): array
    {
        return $this->call('updateCustomerProfile', [$customerId, $customerData]);
    }

    public function changeCustomerPassword(int $customerId, string $currentPassword, string $newPassword): array
    {
        return $this->call('changeCustomerPassword', [$customerId, $currentPassword, $newPassword]);
    }

    // ---- Cart -----------------------------------------------------------

    public function getCart(int $customerId): array
    {
        return $this->call('getCart', [$customerId]);
    }

    public function addToCart(int $customerId, int $foodId, int $quantity): array
    {
        return $this->call('addToCart', [$customerId, $foodId, $quantity]);
    }

    public function updateCartItem(int $customerId, int $foodId, int $quantity): array
    {
        return $this->call('updateCartItem', [$customerId, $foodId, $quantity]);
    }

    public function removeFromCart(int $customerId, int $foodId): array
    {
        return $this->call('removeFromCart', [$customerId, $foodId]);
    }

    public function clearCart(int $customerId): array
    {
        return $this->call('clearCart', [$customerId]);
    }

    // ---- Orders ---------------------------------------------------------

    public function placeOrder(int $customerId, string $deliveryAddress, string $contactPhone, string $paymentMethod): array
    {
        return $this->call('placeOrder', [$customerId, $deliveryAddress, $contactPhone, $paymentMethod]);
    }

    public function getCustomerOrders(int $customerId): array
    {
        return $this->call('getCustomerOrders', [$customerId]);
    }

    public function getOrderDetails(int $orderId): array
    {
        return $this->call('getOrderDetails', [$orderId]);
    }

    public function updateOrderStatus(int $orderId, string $status): array
    {
        return $this->call('updateOrderStatus', [$orderId, $status]);
    }

    /** @param array{status?: ?string, dateFrom?: ?string, dateTo?: ?string} $filter */
    public function getAllOrders(array $filter = []): array
    {
        return $this->call('getAllOrders', [[
            'status' => $filter['status'] ?? null,
            'dateFrom' => $filter['dateFrom'] ?? null,
            'dateTo' => $filter['dateTo'] ?? null,
        ]]);
    }

    // ---- Administration -------------------------------------------------

    /** @param array{categoryId: int, name: string, description: ?string, price: mixed, image: ?string, availability: bool} $foodData */
    public function addFoodItem(array $foodData): array
    {
        return $this->call('addFoodItem', [$this->foodData($foodData)]);
    }

    /** @param array{id: int, categoryId: int, name: string, description: ?string, price: mixed, image: ?string, availability: bool} $foodData */
    public function updateFoodItem(array $foodData): array
    {
        return $this->call('updateFoodItem', [$this->foodData($foodData)]);
    }

    public function deleteFoodItem(int $foodId): array
    {
        return $this->call('deleteFoodItem', [$foodId]);
    }

    /** @param array{categoryName: string, description: ?string} $categoryData */
    public function addCategory(array $categoryData): array
    {
        return $this->call('addCategory', [$this->categoryData($categoryData)]);
    }

    /** @param array{id: int, categoryName: string, description: ?string} $categoryData */
    public function updateCategory(array $categoryData): array
    {
        return $this->call('updateCategory', [$this->categoryData($categoryData)]);
    }

    public function deleteCategory(int $categoryId): array
    {
        return $this->call('deleteCategory', [$categoryId]);
    }

    public function getAllCustomers(): array
    {
        return $this->call('getAllCustomers');
    }

    public function getDashboardStatistics(): array
    {
        return $this->call('getDashboardStatistics');
    }

    public function getSalesReport(?string $dateFrom = null, ?string $dateTo = null): array
    {
        return $this->call('getSalesReport', [(string) $dateFrom, (string) $dateTo]);
    }

    // ---- Introspection (used by the SOAP console and "php artisan soap:demo") ----

    /** Operation signatures as described by the WSDL. */
    public function functions(): array
    {
        return $this->soapClient()->__getFunctions();
    }

    /** Complex types as described by the WSDL. */
    public function types(): array
    {
        return $this->soapClient()->__getTypes();
    }

    /** Every SOAP request/response pair exchanged during this HTTP request. */
    public function exchanges(): array
    {
        return $this->exchanges;
    }

    public function lastExchange(): ?array
    {
        return $this->exchanges ? $this->exchanges[array_key_last($this->exchanges)] : null;
    }

    // ---- Internals ------------------------------------------------------

    /**
     * Send one SOAP request and return the normalized response.
     *
     * @throws SoapServiceException when the server returns a SOAP Fault or is unreachable
     */
    public function call(string $operation, array $arguments = []): mixed
    {
        $client = $this->soapClient();
        $client->__setSoapHeaders($this->authHeader());

        $startedAt = microtime(true);
        $fault = null;

        try {
            $result = $client->__soapCall($operation, $arguments);
        } catch (SoapFault $e) {
            $fault = $e;
        }

        $this->exchanges[] = [
            'operation' => $operation,
            'request' => $this->mask((string) $client->__getLastRequest()),
            'response' => $this->mask((string) $client->__getLastResponse()),
            'durationMs' => round((microtime(true) - $startedAt) * 1000, 1),
            'fault' => $fault !== null,
        ];

        if ($fault) {
            throw SoapServiceException::fromFault($fault);
        }

        return SoapResponseNormalizer::normalize($result);
    }

    private function soapClient(): SoapClient
    {
        try {
            // "@": SoapClient emits PHP warnings *and* throws when the WSDL cannot be loaded.
            return $this->client ??= @$this->factory->make();
        } catch (Throwable $e) {
            // The WSDL could not be downloaded: the SOAP server is not running.
            throw new SoapServiceException(
                'The food ordering service is not reachable right now.',
                SoapServiceException::UNAVAILABLE,
                $e instanceof SoapFault ? $e : null
            );
        }
    }

    /**
     * The <AuthHeader> SOAP header: the website's service key plus the ID of
     * the signed-in user it is acting for. The SOAP server verifies both.
     */
    private function authHeader(): SoapHeader
    {
        return new SoapHeader(config('soap.namespace'), 'AuthHeader', (object) [
            'apiKey' => (string) config('soap.api_key'),
            'actingUserId' => Auth::id(),
        ]);
    }

    private function foodData(array $data): array
    {
        return [
            'id' => $data['id'] ?? null,
            'categoryId' => (int) ($data['categoryId'] ?? 0),
            'name' => (string) ($data['name'] ?? ''),
            'description' => $data['description'] ?? null,
            'price' => (string) ($data['price'] ?? ''),
            'image' => $data['image'] ?? null,
            'availability' => (bool) ($data['availability'] ?? false),
        ];
    }

    private function categoryData(array $data): array
    {
        return [
            'id' => $data['id'] ?? null,
            'categoryName' => (string) ($data['categoryName'] ?? ''),
            'description' => $data['description'] ?? null,
        ];
    }

    /** Hide secrets before a message is shown in the SOAP inspector. */
    private function mask(string $xml): string
    {
        return preg_replace(
            '#<((?:\w+:)?(?:apiKey|password|currentPassword|newPassword))>[^<]*</\1>#',
            '<$1>********</$1>',
            $xml
        );
    }
}
