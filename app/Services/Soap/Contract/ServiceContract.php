<?php

namespace App\Services\Soap\Contract;

/**
 * The single source of truth for the SOAP service contract.
 *
 * WsdlGenerator turns this description into public/wsdl/food-service.wsdl
 * (run "php artisan soap:generate-wsdl" after changing it). Every operation
 * listed here has a method with the same name and parameters in
 * App\Services\Soap\Handlers\FoodServiceHandler and in
 * App\Services\Soap\Clients\FoodServiceClient.
 *
 * Type notation:
 *   int, string, decimal, boolean, dateTime, date  -> XML Schema simple types
 *   Name                                           -> complex type defined in types()
 *   Name[]                                         -> list ("NameArray" wrapper with repeated <item>)
 *   trailing "?"                                   -> optional (minOccurs="0", nillable)
 */
final class ServiceContract
{
    /** @return array<string, array<string, string>> complex type => [field => type] */
    public static function types(): array
    {
        return [
            'AuthHeader' => ['apiKey' => 'string', 'actingUserId' => 'int?'],

            'Category' => ['id' => 'int', 'categoryName' => 'string', 'description' => 'string?', 'foodCount' => 'int'],
            'CategoryData' => ['id' => 'int?', 'categoryName' => 'string', 'description' => 'string?'],

            'FoodItem' => [
                'id' => 'int', 'categoryId' => 'int?', 'categoryName' => 'string?', 'name' => 'string',
                'description' => 'string?', 'price' => 'decimal', 'image' => 'string?',
                'availability' => 'boolean', 'totalSold' => 'int',
            ],
            'FoodData' => [
                'id' => 'int?', 'categoryId' => 'int', 'name' => 'string', 'description' => 'string?',
                'price' => 'decimal', 'image' => 'string?', 'availability' => 'boolean',
            ],

            'Customer' => [
                'id' => 'int', 'name' => 'string', 'email' => 'string', 'phone' => 'string?', 'role' => 'string',
                'registeredAt' => 'dateTime', 'orderCount' => 'int?', 'totalSpent' => 'decimal?',
            ],
            'CustomerData' => ['name' => 'string', 'email' => 'string', 'phone' => 'string'],

            'CartItem' => [
                'foodId' => 'int', 'name' => 'string', 'image' => 'string?', 'categoryName' => 'string?',
                'unitPrice' => 'decimal', 'quantity' => 'int', 'subtotal' => 'decimal', 'availability' => 'boolean',
            ],
            'Cart' => ['customerId' => 'int', 'items' => 'CartItem[]', 'itemCount' => 'int', 'total' => 'decimal'],

            'OrderItem' => [
                'foodId' => 'int', 'name' => 'string', 'image' => 'string?', 'quantity' => 'int',
                'unitPrice' => 'decimal', 'subtotal' => 'decimal',
            ],
            'Order' => [
                'id' => 'int', 'orderNumber' => 'string', 'customerId' => 'int', 'customerName' => 'string',
                'customerEmail' => 'string', 'totalAmount' => 'decimal', 'deliveryAddress' => 'string',
                'contactPhone' => 'string', 'paymentMethod' => 'string', 'paymentStatus' => 'string',
                'orderStatus' => 'string', 'orderDate' => 'dateTime', 'itemCount' => 'int', 'items' => 'OrderItem[]',
            ],
            'OrderFilter' => ['status' => 'string?', 'dateFrom' => 'string?', 'dateTo' => 'string?'],

            'OperationResult' => ['success' => 'boolean', 'message' => 'string'],

            'StatusCount' => ['status' => 'string', 'count' => 'int'],
            'PopularFood' => ['foodId' => 'int', 'name' => 'string', 'quantitySold' => 'int', 'revenue' => 'decimal'],
            'DailySales' => ['date' => 'date', 'orderCount' => 'int', 'sales' => 'decimal'],
            'DashboardStatistics' => [
                'totalCustomers' => 'int', 'totalFoodItems' => 'int', 'totalOrders' => 'int', 'totalSales' => 'decimal',
                'pendingOrders' => 'int', 'todayOrders' => 'int', 'todaySales' => 'decimal',
                'statusSummary' => 'StatusCount[]', 'popularFoods' => 'PopularFood[]',
                'recentOrders' => 'Order[]', 'dailySales' => 'DailySales[]',
            ],
            'SalesReport' => [
                'dateFrom' => 'date', 'dateTo' => 'date', 'totalOrders' => 'int', 'completedOrders' => 'int',
                'cancelledOrders' => 'int', 'totalSales' => 'decimal', 'averageOrderValue' => 'decimal',
                'statusSummary' => 'StatusCount[]', 'popularFoods' => 'PopularFood[]', 'dailySales' => 'DailySales[]',
            ],
        ];
    }

    /**
     * @return array<string, array{doc: string, access: string, input: array<string, string>, output: string}>
     *
     * access: public   - no credentials needed
     *         client   - valid AuthHeader apiKey (the trusted website)
     *         customer - apiKey + acting user who owns the data (or an administrator)
     *         admin    - apiKey + acting user with the "admin" role
     */
    public static function operations(): array
    {
        return [
            // ---- Food ---------------------------------------------------
            'getFoodItems' => ['doc' => 'Returns every food item on the menu.', 'access' => 'public',
                'input' => [], 'output' => 'FoodItem[]'],
            'getFoodById' => ['doc' => 'Returns one food item by its ID.', 'access' => 'public',
                'input' => ['foodId' => 'int'], 'output' => 'FoodItem'],
            'getFoodByCategory' => ['doc' => 'Returns the food items that belong to a category.', 'access' => 'public',
                'input' => ['categoryId' => 'int'], 'output' => 'FoodItem[]'],
            'searchFood' => ['doc' => 'Searches food items by name or description.', 'access' => 'public',
                'input' => ['keyword' => 'string'], 'output' => 'FoodItem[]'],
            'getCategories' => ['doc' => 'Returns all food categories.', 'access' => 'public',
                'input' => [], 'output' => 'Category[]'],

            // ---- Customer -----------------------------------------------
            'registerCustomer' => ['doc' => 'Creates a new customer account.', 'access' => 'client',
                'input' => ['name' => 'string', 'email' => 'string', 'phone' => 'string', 'password' => 'string'], 'output' => 'Customer'],
            'loginCustomer' => ['doc' => 'Verifies an email/password pair and returns the account (never the password).', 'access' => 'client',
                'input' => ['email' => 'string', 'password' => 'string'], 'output' => 'Customer'],
            'getCustomerProfile' => ['doc' => 'Returns the profile of a customer.', 'access' => 'customer',
                'input' => ['customerId' => 'int'], 'output' => 'Customer'],
            'updateCustomerProfile' => ['doc' => 'Updates the name, email and phone of a customer.', 'access' => 'customer',
                'input' => ['customerId' => 'int', 'customerData' => 'CustomerData'], 'output' => 'Customer'],
            'changeCustomerPassword' => ['doc' => 'Changes the password after verifying the current one.', 'access' => 'customer',
                'input' => ['customerId' => 'int', 'currentPassword' => 'string', 'newPassword' => 'string'], 'output' => 'OperationResult'],

            // ---- Cart ---------------------------------------------------
            'getCart' => ['doc' => 'Returns the shopping cart of a customer with server-calculated totals.', 'access' => 'customer',
                'input' => ['customerId' => 'int'], 'output' => 'Cart'],
            'addToCart' => ['doc' => 'Adds a quantity of a food item to the cart.', 'access' => 'customer',
                'input' => ['customerId' => 'int', 'foodId' => 'int', 'quantity' => 'int'], 'output' => 'Cart'],
            'updateCartItem' => ['doc' => 'Sets the quantity of a food item already in the cart.', 'access' => 'customer',
                'input' => ['customerId' => 'int', 'foodId' => 'int', 'quantity' => 'int'], 'output' => 'Cart'],
            'removeFromCart' => ['doc' => 'Removes a food item from the cart.', 'access' => 'customer',
                'input' => ['customerId' => 'int', 'foodId' => 'int'], 'output' => 'Cart'],
            'clearCart' => ['doc' => 'Removes every item from the cart.', 'access' => 'customer',
                'input' => ['customerId' => 'int'], 'output' => 'Cart'],

            // ---- Orders -------------------------------------------------
            'placeOrder' => ['doc' => 'Creates an order from the cart inside a database transaction.', 'access' => 'customer',
                'input' => ['customerId' => 'int', 'deliveryAddress' => 'string', 'contactPhone' => 'string', 'paymentMethod' => 'string'], 'output' => 'Order'],
            'getCustomerOrders' => ['doc' => 'Returns the orders of a customer, newest first (without line items).', 'access' => 'customer',
                'input' => ['customerId' => 'int'], 'output' => 'Order[]'],
            'getOrderDetails' => ['doc' => 'Returns one order including its line items.', 'access' => 'customer',
                'input' => ['orderId' => 'int'], 'output' => 'Order'],
            'updateOrderStatus' => ['doc' => 'Moves an order to a new status. Administrators may make any valid transition; a customer may only cancel their own pending order.', 'access' => 'customer',
                'input' => ['orderId' => 'int', 'status' => 'string'], 'output' => 'Order'],
            'getAllOrders' => ['doc' => 'Returns all orders, optionally filtered by status and date range (without line items).', 'access' => 'admin',
                'input' => ['filter' => 'OrderFilter'], 'output' => 'Order[]'],

            // ---- Administration -----------------------------------------
            'addFoodItem' => ['doc' => 'Adds a food item to the menu.', 'access' => 'admin',
                'input' => ['foodData' => 'FoodData'], 'output' => 'FoodItem'],
            'updateFoodItem' => ['doc' => 'Updates the food item identified by foodData.id.', 'access' => 'admin',
                'input' => ['foodData' => 'FoodData'], 'output' => 'FoodItem'],
            'deleteFoodItem' => ['doc' => 'Removes a food item from the menu (order history is preserved).', 'access' => 'admin',
                'input' => ['foodId' => 'int'], 'output' => 'OperationResult'],
            'addCategory' => ['doc' => 'Adds a food category.', 'access' => 'admin',
                'input' => ['categoryData' => 'CategoryData'], 'output' => 'Category'],
            'updateCategory' => ['doc' => 'Updates the category identified by categoryData.id.', 'access' => 'admin',
                'input' => ['categoryData' => 'CategoryData'], 'output' => 'Category'],
            'deleteCategory' => ['doc' => 'Deletes a category that has no food items.', 'access' => 'admin',
                'input' => ['categoryId' => 'int'], 'output' => 'OperationResult'],
            'getAllCustomers' => ['doc' => 'Returns all customer accounts (never passwords).', 'access' => 'admin',
                'input' => [], 'output' => 'Customer[]'],
            'getDashboardStatistics' => ['doc' => 'Returns the figures shown on the administrator dashboard.', 'access' => 'admin',
                'input' => [], 'output' => 'DashboardStatistics'],
            'getSalesReport' => ['doc' => 'Returns sales figures for a date range (YYYY-MM-DD; empty = last 30 days).', 'access' => 'admin',
                'input' => ['dateFrom' => 'string', 'dateTo' => 'string'], 'output' => 'SalesReport'],
        ];
    }
}
