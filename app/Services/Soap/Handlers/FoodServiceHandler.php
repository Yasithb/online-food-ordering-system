<?php

namespace App\Services\Soap\Handlers;

use App\Enums\OrderStatus;
use App\Exceptions\ServiceException;
use App\Services\CartService;
use App\Services\CategoryService;
use App\Services\CustomerService;
use App\Services\DashboardService;
use App\Services\FoodService;
use App\Services\OrderService;
use App\Services\Soap\Security\SoapAccessGuard;
use App\Services\Soap\Support\SoapTypeMapper as Map;
use Illuminate\Support\Facades\Log;
use SoapFault;
use Throwable;

/**
 * The object PHP's SoapServer dispatches to.
 *
 * Each public method is one SOAP operation from the WSDL: same name, same
 * parameters, in the same order. A method only (1) checks authorization,
 * (2) delegates to a service class that talks to MySQL through Eloquent and
 * (3) maps the result to the structure declared in the WSDL.
 *
 * Failures are reported to the caller as SOAP Faults:
 *   faultcode "Client" - the request was wrong (detail/errorCode says why)
 *   faultcode "Server" - unexpected error (details are logged, never returned)
 */
class FoodServiceHandler
{
    public function __construct(
        private readonly SoapAccessGuard $guard,
        private readonly FoodService $foods,
        private readonly CategoryService $categories,
        private readonly CustomerService $customers,
        private readonly CartService $carts,
        private readonly OrderService $orders,
        private readonly DashboardService $dashboard,
    ) {}

    /**
     * SOAP header handler. SoapServer calls this automatically (before the
     * operation) when the request contains an <AuthHeader> header element.
     */
    public function AuthHeader($header): void
    {
        $this->guard->setCredentials($header->apiKey ?? null, $header->actingUserId ?? null);
    }

    // ------------------------------------------------------------------
    // Food operations (public)
    // ------------------------------------------------------------------

    public function getFoodItems()
    {
        return $this->run(fn () => Map::foods($this->foods->all()));
    }

    public function getFoodById($foodId)
    {
        return $this->run(fn () => Map::food($this->foods->find($foodId)));
    }

    public function getFoodByCategory($categoryId)
    {
        return $this->run(fn () => Map::foods($this->foods->byCategory($categoryId)));
    }

    public function searchFood($keyword)
    {
        return $this->run(fn () => Map::foods($this->foods->search($keyword)));
    }

    public function getCategories()
    {
        return $this->run(fn () => Map::list($this->categories->all(), Map::category(...)));
    }

    // ------------------------------------------------------------------
    // Customer operations
    // ------------------------------------------------------------------

    public function registerCustomer($name, $email, $phone, $password)
    {
        return $this->run(function () use ($name, $email, $phone, $password) {
            $this->guard->requireTrustedClient();

            return Map::customer($this->customers->register($name, $email, $phone, $password));
        });
    }

    public function loginCustomer($email, $password)
    {
        return $this->run(function () use ($email, $password) {
            $this->guard->requireTrustedClient();

            return Map::customer($this->customers->login($email, $password));
        });
    }

    public function getCustomerProfile($customerId)
    {
        return $this->run(function () use ($customerId) {
            $this->guard->requireCustomerAccess($customerId);

            return Map::customer($this->customers->find($customerId));
        });
    }

    public function updateCustomerProfile($customerId, $customerData)
    {
        return $this->run(function () use ($customerId, $customerData) {
            $this->guard->requireCustomerAccess($customerId);

            return Map::customer($this->customers->updateProfile($customerId, (array) $customerData));
        });
    }

    public function changeCustomerPassword($customerId, $currentPassword, $newPassword)
    {
        return $this->run(function () use ($customerId, $currentPassword, $newPassword) {
            $this->guard->requireCustomerAccess($customerId);
            $this->customers->changePassword($customerId, $currentPassword, $newPassword);

            return Map::result('Password changed successfully.');
        });
    }

    // ------------------------------------------------------------------
    // Cart operations
    // ------------------------------------------------------------------

    public function getCart($customerId)
    {
        return $this->run(function () use ($customerId) {
            $this->guard->requireCustomerAccess($customerId);

            return Map::cart($this->carts->get($customerId));
        });
    }

    public function addToCart($customerId, $foodId, $quantity)
    {
        return $this->run(function () use ($customerId, $foodId, $quantity) {
            $this->guard->requireCustomerAccess($customerId);

            return Map::cart($this->carts->add($customerId, $foodId, $quantity));
        });
    }

    public function updateCartItem($customerId, $foodId, $quantity)
    {
        return $this->run(function () use ($customerId, $foodId, $quantity) {
            $this->guard->requireCustomerAccess($customerId);

            return Map::cart($this->carts->update($customerId, $foodId, $quantity));
        });
    }

    public function removeFromCart($customerId, $foodId)
    {
        return $this->run(function () use ($customerId, $foodId) {
            $this->guard->requireCustomerAccess($customerId);

            return Map::cart($this->carts->remove($customerId, $foodId));
        });
    }

    public function clearCart($customerId)
    {
        return $this->run(function () use ($customerId) {
            $this->guard->requireCustomerAccess($customerId);

            return Map::cart($this->carts->clear($customerId));
        });
    }

    // ------------------------------------------------------------------
    // Order operations
    // ------------------------------------------------------------------

    public function placeOrder($customerId, $deliveryAddress, $contactPhone, $paymentMethod)
    {
        return $this->run(function () use ($customerId, $deliveryAddress, $contactPhone, $paymentMethod) {
            $this->guard->requireCustomerAccess($customerId);

            return Map::order($this->orders->place($customerId, $deliveryAddress, $contactPhone, $paymentMethod), true);
        });
    }

    public function getCustomerOrders($customerId)
    {
        return $this->run(function () use ($customerId) {
            $this->guard->requireCustomerAccess($customerId);

            return Map::orders($this->orders->forCustomer($customerId));
        });
    }

    public function getOrderDetails($orderId)
    {
        return $this->run(function () use ($orderId) {
            $this->guard->requireUser();
            $order = $this->orders->find($orderId);
            $this->guard->requireOrderAccess($order);

            return Map::order($order, true);
        });
    }

    public function updateOrderStatus($orderId, $status)
    {
        return $this->run(function () use ($orderId, $status) {
            $this->guard->requireUser();
            $order = $this->orders->find($orderId);
            $actor = $this->guard->requireOrderAccess($order);

            // A customer may only cancel their own order, and only while it is still pending.
            if (! $actor->isAdmin()) {
                if (strcasecmp(trim((string) $status), OrderStatus::Cancelled->value) !== 0) {
                    throw ServiceException::forbidden('Only an administrator can change the status of an order.');
                }
                if ($order->status() !== OrderStatus::Pending) {
                    throw ServiceException::conflict('This order is already being processed and can no longer be cancelled.');
                }
            }

            return Map::order($this->orders->updateStatus($orderId, $status), true);
        });
    }

    public function getAllOrders($filter)
    {
        return $this->run(function () use ($filter) {
            $this->guard->requireAdmin();

            return Map::orders($this->orders->all([
                'status' => $filter->status ?? null,
                'date_from' => $filter->dateFrom ?? null,
                'date_to' => $filter->dateTo ?? null,
            ]));
        });
    }

    // ------------------------------------------------------------------
    // Administrator operations
    // ------------------------------------------------------------------

    public function addFoodItem($foodData)
    {
        return $this->run(function () use ($foodData) {
            $this->guard->requireAdmin();

            return Map::food($this->foods->create($this->foodAttributes($foodData)));
        });
    }

    public function updateFoodItem($foodData)
    {
        return $this->run(function () use ($foodData) {
            $this->guard->requireAdmin();

            return Map::food($this->foods->update($foodData->id ?? null, $this->foodAttributes($foodData)));
        });
    }

    public function deleteFoodItem($foodId)
    {
        return $this->run(function () use ($foodId) {
            $this->guard->requireAdmin();
            $food = $this->foods->delete($foodId);

            return Map::result("\"{$food->name}\" was removed from the menu.");
        });
    }

    public function addCategory($categoryData)
    {
        return $this->run(function () use ($categoryData) {
            $this->guard->requireAdmin();

            return Map::category($this->categories->create($this->categoryAttributes($categoryData)));
        });
    }

    public function updateCategory($categoryData)
    {
        return $this->run(function () use ($categoryData) {
            $this->guard->requireAdmin();

            return Map::category($this->categories->update($categoryData->id ?? null, $this->categoryAttributes($categoryData)));
        });
    }

    public function deleteCategory($categoryId)
    {
        return $this->run(function () use ($categoryId) {
            $this->guard->requireAdmin();
            $category = $this->categories->delete($categoryId);

            return Map::result("Category \"{$category->category_name}\" was deleted.");
        });
    }

    public function getAllCustomers()
    {
        return $this->run(function () {
            $this->guard->requireAdmin();

            return Map::list($this->customers->allCustomers(), Map::customer(...));
        });
    }

    public function getDashboardStatistics()
    {
        return $this->run(function () {
            $this->guard->requireAdmin();

            return Map::dashboard($this->dashboard->statistics());
        });
    }

    public function getSalesReport($dateFrom, $dateTo)
    {
        return $this->run(function () use ($dateFrom, $dateTo) {
            $this->guard->requireAdmin();

            return Map::salesReport($this->dashboard->salesReport($dateFrom, $dateTo));
        });
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Run an operation and translate every failure into a SOAP Fault.
     */
    private function run(callable $operation)
    {
        try {
            return $operation();
        } catch (ServiceException $e) {
            throw new SoapFault('Client', $e->getMessage(), null, (object) ['errorCode' => $e->errorCode]);
        } catch (Throwable $e) {
            // Log the real cause; never expose stack traces or SQL errors to callers.
            Log::error('SOAP operation failed: '.$e->getMessage(), ['exception' => $e]);

            throw new SoapFault('Server', 'The service could not process the request. Please try again later.', null, (object) ['errorCode' => 'SERVER_ERROR']);
        }
    }

    /** WSDL FoodData (camelCase) -> service attributes (snake_case). */
    private function foodAttributes($foodData): array
    {
        return [
            'category_id' => $foodData->categoryId ?? null,
            'name' => $foodData->name ?? null,
            'description' => $foodData->description ?? null,
            'price' => $foodData->price ?? null,
            'image' => $foodData->image ?? null,
            'availability' => $foodData->availability ?? null,
        ];
    }

    private function categoryAttributes($categoryData): array
    {
        return [
            'category_name' => $categoryData->categoryName ?? null,
            'description' => $categoryData->description ?? null,
        ];
    }
}
