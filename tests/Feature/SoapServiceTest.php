<?php

namespace Tests\Feature;

use App\Exceptions\SoapServiceException;
use App\Models\Category;
use App\Models\FoodItem;
use App\Models\Order;
use App\Models\User;
use App\Services\Soap\Clients\FoodServiceClient;
use App\Services\Soap\Contract\ServiceContract;
use App\Services\Soap\Contract\WsdlGenerator;
use App\Services\Soap\Handlers\FoodServiceHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use SoapClient;
use Tests\TestCase;

/**
 * Tests of the SOAP web service itself: the WSDL, the HTTP endpoint, the
 * SoapClient <-> SoapServer round trip, SOAP Faults and access control.
 */
class SoapServiceTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private FoodItem $kottu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create(['category_name' => 'Kottu', 'description' => 'Street food']);
        $this->kottu = FoodItem::factory()->create([
            'category_id' => $this->category->id, 'name' => 'Chicken Kottu', 'description' => 'Chopped roti', 'price' => 1100,
        ]);
    }

    private function authHeader(?int $actingUserId = null, ?string $apiKey = null): string
    {
        return '<ns1:AuthHeader><apiKey>'.($apiKey ?? config('soap.api_key')).'</apiKey>'
            .($actingUserId ? "<actingUserId>{$actingUserId}</actingUserId>" : '').'</ns1:AuthHeader>';
    }

    private function assertFault(callable $call, string $errorCode, ?string $message = null): void
    {
        try {
            $call();
        } catch (SoapServiceException $e) {
            $this->assertSame($errorCode, $e->errorCode, $e->getMessage());
            if ($message !== null) {
                $this->assertSame($message, $e->getMessage());
            }

            return;
        }

        $this->fail("Expected a SOAP Fault with error code {$errorCode}.");
    }

    // ---- WSDL ------------------------------------------------------------------

    public function test_soap_endpoint_is_accessible_and_serves_the_wsdl(): void
    {
        $response = $this->get('/soap/food-service?wsdl');

        $response->assertOk()->assertHeader('Content-Type', 'text/xml; charset=utf-8');
        $response->assertSee('<definitions', false);
        $response->assertSee('<operation name="getFoodById">', false);
        $response->assertSee('<soap:address location="'.config('soap.endpoint').'"/>', false);

        $this->get('/soap/food-service')->assertOk()->assertSee('SOAP service');
    }

    public function test_wsdl_can_be_loaded_by_soap_client_and_matches_the_server(): void
    {
        $client = new SoapClient(config('soap.wsdl_path'), ['cache_wsdl' => WSDL_CACHE_NONE]);

        $signatures = $client->__getFunctions();
        $operations = array_map(fn (string $signature) => preg_replace('/^\S+ (\w+)\(.*$/', '$1', $signature), $signatures);

        // Every operation of the contract is in the WSDL, and nothing else.
        $this->assertEqualsCanonicalizing(array_keys(ServiceContract::operations()), $operations);

        // Every WSDL operation is implemented by the server and the client, with the same parameters.
        foreach (ServiceContract::operations() as $name => $operation) {
            foreach ([FoodServiceHandler::class, FoodServiceClient::class] as $class) {
                $this->assertTrue(method_exists($class, $name), "{$class}::{$name}() is missing.");
            }

            $parameters = array_map(fn ($p) => $p->getName(), (new \ReflectionMethod(FoodServiceHandler::class, $name))->getParameters());
            $this->assertSame(array_keys($operation['input']), $parameters, "Parameters of {$name}() differ from the WSDL.");
        }

        $this->assertContains('FoodItem getFoodById(int $foodId)', $signatures);
        $this->assertContains('Order placeOrder(int $customerId, string $deliveryAddress, string $contactPhone, string $paymentMethod)', $signatures);
        $this->assertNotEmpty(array_filter($client->__getTypes(), fn (string $type) => str_starts_with($type, 'struct FoodItem {')));
    }

    public function test_wsdl_file_is_up_to_date_with_the_contract(): void
    {
        $this->assertSame(
            app(WsdlGenerator::class)->generate('http://127.0.0.1:8001/soap/food-service'),
            preg_replace('/(<soap:address location=")[^"]*/', '${1}http://127.0.0.1:8001/soap/food-service', file_get_contents(config('soap.wsdl_path'))),
            'Run "php artisan soap:generate-wsdl" after changing ServiceContract.'
        );
    }

    // ---- SoapClient -> SoapServer -> database ------------------------------------

    public function test_soap_client_can_call_get_food_items(): void
    {
        FoodItem::factory()->unavailable()->create(['category_id' => $this->category->id, 'name' => 'Seafood Kottu']);

        $foods = $this->soap()->getFoodItems();

        $this->assertCount(2, $foods);
        $this->assertSame(['Chicken Kottu', 'Seafood Kottu'], array_column($foods, 'name'));   // available first
        $this->assertSame([true, false], array_column($foods, 'availability'));
    }

    public function test_soap_client_can_call_get_food_by_id(): void
    {
        $food = $this->soap()->getFoodById($this->kottu->id);

        $this->assertSame([
            'id' => $this->kottu->id,
            'categoryId' => $this->category->id,
            'categoryName' => 'Kottu',
            'name' => 'Chicken Kottu',
            'description' => 'Chopped roti',
            'price' => 1100.0,
            'image' => null,
            'availability' => true,
            'totalSold' => 0,
        ], $food);
    }

    public function test_real_soap_xml_messages_are_exchanged(): void
    {
        $this->soap()->getFoodById($this->kottu->id);
        $exchange = $this->soap()->lastExchange();

        $this->assertSame('getFoodById', $exchange['operation']);
        $this->assertFalse($exchange['fault']);

        // Request built by SoapClient
        $this->assertStringContainsString('<SOAP-ENV:Envelope', $exchange['request']);
        $this->assertStringContainsString("<ns1:getFoodById><foodId>{$this->kottu->id}</foodId></ns1:getFoodById>", $exchange['request']);
        $this->assertStringContainsString('<ns1:AuthHeader>', $exchange['request']);
        $this->assertStringNotContainsString(config('soap.api_key'), $exchange['request'], 'The API key must be masked in the inspector.');

        // Response built by SoapServer
        $this->assertStringContainsString('<ns1:getFoodByIdResponse>', $exchange['response']);
        $this->assertStringContainsString('<name>Chicken Kottu</name>', $exchange['response']);
        $this->assertStringContainsString('<price>1100.00</price>', $exchange['response']);
    }

    public function test_soap_client_can_call_get_categories_and_search(): void
    {
        Category::factory()->create(['category_name' => 'Beverages']);

        $categories = $this->soap()->getCategories();

        $this->assertSame(['Beverages', 'Kottu'], array_column($categories, 'categoryName'));
        $this->assertSame(1, $categories[1]['foodCount']);
        $this->assertSame('Street food', $categories[1]['description']);

        $this->assertSame(['Chicken Kottu'], array_column($this->soap()->searchFood('chick'), 'name'));
        $this->assertSame([], $this->soap()->searchFood('pizza'));
        $this->assertSame(['Chicken Kottu'], array_column($this->soap()->getFoodByCategory($this->category->id), 'name'));
    }

    public function test_soap_operations_use_the_database(): void
    {
        $this->assertCount(1, $this->soap()->getFoodItems());

        $this->kottu->update(['price' => 1250.75, 'name' => 'Chicken Kottu Special']);
        FoodItem::factory()->create(['category_id' => $this->category->id]);

        $this->assertCount(2, $this->soap()->getFoodItems());
        $food = $this->soap()->getFoodById($this->kottu->id);
        $this->assertSame('Chicken Kottu Special', $food['name']);
        $this->assertSame(1250.75, $food['price']);
    }

    public function test_soap_client_can_call_cart_and_order_operations(): void
    {
        $customer = $this->customer(['name' => 'Nimal Perera']);
        $this->actingAs($customer);

        $cart = $this->soap()->addToCart($customer->id, $this->kottu->id, 2);
        $this->assertSame(2, $cart['itemCount']);
        $this->assertSame(2200.0, $cart['total']);
        $this->assertSame('Chicken Kottu', $cart['items'][0]['name']);

        $order = $this->soap()->placeOrder($customer->id, 'No. 24, Galle Road, Colombo 03', '0771234567', 'Cash on Delivery');

        $this->assertSame('Pending', $order['orderStatus']);
        $this->assertSame(2200.0, $order['totalAmount']);
        $this->assertSame('Nimal Perera', $order['customerName']);
        $this->assertSame([['foodId' => $this->kottu->id, 'name' => 'Chicken Kottu', 'image' => null, 'quantity' => 2, 'unitPrice' => 1100.0, 'subtotal' => 2200.0]], $order['items']);

        // The order really is in the database, and the cart was emptied.
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'order_number' => $order['orderNumber'], 'user_id' => $customer->id, 'total_amount' => 2200]);
        $this->assertSame([], $this->soap()->getCart($customer->id)['items']);

        $this->assertSame([$order['orderNumber']], array_column($this->soap()->getCustomerOrders($customer->id), 'orderNumber'));
        $this->assertSame($order['orderNumber'], $this->soap()->getOrderDetails($order['id'])['orderNumber']);
    }

    public function test_customer_operations_never_return_passwords(): void
    {
        $registered = $this->soap()->registerCustomer('Nimal Perera', 'nimal@example.com', '0771234567', 'Secret123');
        $response = $this->soap()->lastExchange();

        $this->assertSame(['id', 'name', 'email', 'phone', 'role', 'registeredAt', 'orderCount', 'totalSpent'], array_keys($registered));
        $this->assertSame('customer', $registered['role']);
        $this->assertStringNotContainsString('Secret123', $response['request'], 'Passwords are masked in the inspector.');

        $user = User::findOrFail($registered['id']);
        $loggedIn = $this->soap()->loginCustomer('nimal@example.com', 'Secret123');
        $this->assertSame($user->id, $loggedIn['id']);

        foreach ($this->soap()->exchanges() as $exchange) {
            $this->assertStringNotContainsString($user->password, $exchange['response']);
            $this->assertStringNotContainsStringIgnoringCase('password', $exchange['response']);
        }

        $this->assertFault(fn () => $this->soap()->loginCustomer('nimal@example.com', 'wrong'), 'UNAUTHORIZED', 'Invalid email address or password.');
    }

    // ---- SOAP Faults ---------------------------------------------------------------

    public function test_invalid_soap_input_produces_a_meaningful_soap_fault(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer);

        $this->assertFault(fn () => $this->soap()->getFoodById(999999), 'NOT_FOUND', 'Food item #999999 was not found.');
        $this->assertFault(fn () => $this->soap()->getFoodById(0), 'VALIDATION', 'The food ID must be a positive whole number.');
        $this->assertFault(fn () => $this->soap()->searchFood('   '), 'VALIDATION', 'Please enter a search keyword.');
        $this->assertFault(fn () => $this->soap()->addToCart($customer->id, $this->kottu->id, 0), 'VALIDATION', 'The quantity must be at least 1.');
        $this->assertFault(fn () => $this->soap()->placeOrder($customer->id, 'x', '123', 'Card'), 'VALIDATION');
        $this->assertFault(fn () => $this->soap()->registerCustomer('A', 'bad-email', '1', 'short'), 'VALIDATION');
        $this->assertFault(fn () => $this->soap()->call('noSuchOperation'), 'VALIDATION');

        $fault = $this->soap()->exchanges()[0];
        $this->assertTrue($fault['fault']);
        $this->assertStringContainsString('<faultcode>SOAP-ENV:Client</faultcode>', $fault['response']);
        $this->assertStringContainsString('<faultstring>Food item #999999 was not found.</faultstring>', $fault['response']);
        $this->assertStringContainsString('<detail><errorCode>NOT_FOUND</errorCode></detail>', $fault['response']);
    }

    public function test_unexpected_errors_become_a_generic_server_fault(): void
    {
        FoodItem::retrieved(fn () => throw new \RuntimeException('SQLSTATE[HY000]: secret internal detail'));

        $this->assertFault(
            fn () => $this->soap()->getFoodById($this->kottu->id),
            'SERVER_ERROR',
            'The service could not process the request. Please try again later.'
        );

        $response = $this->soap()->lastExchange()['response'];
        $this->assertStringContainsString('<faultcode>SOAP-ENV:Server</faultcode>', $response);
        $this->assertStringNotContainsString('SQLSTATE', $response);
    }

    // ---- The HTTP endpoint, called like an external SOAP client would ----------------

    public function test_http_endpoint_answers_a_raw_soap_request_with_database_data(): void
    {
        $response = $this->postSoap("<ns1:getFoodById><foodId>{$this->kottu->id}</foodId></ns1:getFoodById>");

        $response->assertOk()->assertHeader('Content-Type', 'text/xml; charset=utf-8');

        $xml = simplexml_load_string($response->getContent());
        $food = $xml->children('http://schemas.xmlsoap.org/soap/envelope/')->Body
            ->children('urn:online-food-ordering')->getFoodByIdResponse->children()->return;

        $this->assertSame((string) $this->kottu->id, (string) $food->id);
        $this->assertSame('Chicken Kottu', (string) $food->name);
        $this->assertSame('1100.00', (string) $food->price);
        $this->assertSame('true', (string) $food->availability);
    }

    public function test_http_endpoint_returns_soap_faults_with_status_500(): void
    {
        $this->postSoap('<ns1:getFoodById><foodId>999999</foodId></ns1:getFoodById>')
            ->assertStatus(500)
            ->assertSee('<faultcode>SOAP-ENV:Client</faultcode>', false)
            ->assertSee('<faultstring>Food item #999999 was not found.</faultstring>', false);

    }

    public function test_malformed_soap_requests_get_a_clear_client_fault(): void
    {
        $raw = fn (string $xml) => $this->call('POST', '/soap/food-service', [], [], [], ['CONTENT_TYPE' => 'text/xml'], $xml);

        $raw('this is not xml')->assertStatus(500)->assertSee('<faultstring>The request is not well-formed XML.</faultstring>', false);
        $raw('')->assertStatus(500)->assertSee('The request body is empty.', false);
        $raw('<Envelope xmlns="urn:x"><Body><getFoodItems/></Body></Envelope>')
            ->assertStatus(500)->assertSee('<faultcode>SOAP-ENV:VersionMismatch</faultcode>', false);

        // An XML external entity (XXE) attack is refused outright.
        $raw('<?xml version="1.0"?><!DOCTYPE x [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><x>&xxe;</x>')
            ->assertStatus(500)->assertSee('DTD', false)->assertDontSee('root:');

        $this->postSoap('<ns1:dropDatabase/>')
            ->assertStatus(500)->assertSee('<faultcode>SOAP-ENV:Client</faultcode>', false)->assertSee('Unknown operation', false);
        $this->postSoap('<ns1:getFoodById/>')
            ->assertStatus(500)->assertSee('Missing parameter "foodId" for operation getFoodById.', false);
        $this->postSoap('<ns1:getFoodById><foodId>abc</foodId></ns1:getFoodById>')
            ->assertStatus(500)->assertSee('The value of "foodId" must be a whole number.', false);
        $this->postSoap('<ns1:addFoodItem><foodData><name>x</name></foodData></ns1:addFoodItem>')
            ->assertStatus(500)->assertSee('Missing element "categoryId" in "foodData".', false);
    }

    public function test_soap_inspector_lists_the_calls_made_for_a_page(): void
    {
        config(['soap.debug_panel' => true]);

        // The inspector is an administrator tool: it was removed from the customer pages.
        $this->get("/menu/{$this->kottu->id}")
            ->assertOk()
            ->assertDontSee('SOAP activity for this page');

        $this->actingAs($this->admin())
            ->get("/admin/foods/{$this->kottu->id}/edit")
            ->assertOk()
            ->assertSee('SOAP activity for this page')
            ->assertSee('getFoodById')
            ->assertSee('&lt;ns1:getFoodByIdResponse&gt;', false)
            ->assertDontSee(config('soap.api_key'));
    }

    // ---- Security ---------------------------------------------------------------------

    public function test_protected_operations_require_valid_service_credentials(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();

        // No AuthHeader at all (e.g. somebody calling the endpoint directly)
        foreach ([
            '<ns1:getAllCustomers/>',
            "<ns1:getCart><customerId>{$customer->id}</customerId></ns1:getCart>",
            '<ns1:loginCustomer><email>a@b.lk</email><password>x</password></ns1:loginCustomer>',
            "<ns1:deleteFoodItem><foodId>{$this->kottu->id}</foodId></ns1:deleteFoodItem>",
        ] as $body) {
            $this->postSoap($body)->assertStatus(500)->assertSee('<errorCode>UNAUTHORIZED</errorCode>', false);
        }

        // Wrong API key, even when claiming to act for an administrator
        $this->postSoap('<ns1:getAllCustomers/>', $this->authHeader($admin->id, 'wrong-key'))
            ->assertStatus(500)->assertSee('<errorCode>UNAUTHORIZED</errorCode>', false);

        // Correct key but no user
        $this->postSoap('<ns1:getAllCustomers/>', $this->authHeader())
            ->assertStatus(500)->assertSee('<errorCode>UNAUTHORIZED</errorCode>', false);

        // Correct key and an administrator: allowed
        $this->postSoap('<ns1:getAllCustomers/>', $this->authHeader($admin->id))
            ->assertOk()->assertSee("<email>{$customer->email}</email>", false)->assertDontSee('password');

        $this->assertNotSoftDeleted('food_items', ['id' => $this->kottu->id]);
    }

    public function test_administrator_operations_verify_the_role_on_the_server(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer);

        foreach ([
            fn () => $this->soap()->getAllCustomers(),
            fn () => $this->soap()->getDashboardStatistics(),
            fn () => $this->soap()->getAllOrders(),
            fn () => $this->soap()->getSalesReport(),
            fn () => $this->soap()->addCategory(['categoryName' => 'Hacked']),
            fn () => $this->soap()->updateCategory(['id' => $this->category->id, 'categoryName' => 'Hacked']),
            fn () => $this->soap()->deleteCategory($this->category->id),
            fn () => $this->soap()->addFoodItem(['categoryId' => $this->category->id, 'name' => 'Free food', 'price' => 0, 'availability' => true]),
            fn () => $this->soap()->updateFoodItem(['id' => $this->kottu->id, 'categoryId' => $this->category->id, 'name' => 'Chicken Kottu', 'price' => 1, 'availability' => true]),
            fn () => $this->soap()->deleteFoodItem($this->kottu->id),
        ] as $attempt) {
            $this->assertFault($attempt, 'FORBIDDEN', 'Administrator privileges are required for this operation.');
        }

        $this->assertSame('1100.00', $this->kottu->fresh()->price);
        $this->assertSame(1, Category::count());
    }

    public function test_customers_can_only_reach_their_own_data_through_soap(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $order = Order::create([
            'order_number' => 'ORD-TEST-000001', 'user_id' => $other->id, 'total_amount' => 1100,
            'delivery_address' => 'No. 24, Galle Road, Colombo 03', 'contact_phone' => '0771234567',
            'payment_method' => 'Cash on Delivery', 'payment_status' => 'Pending', 'order_status' => 'Pending', 'order_date' => now(),
        ]);
        $this->actingAs($customer);

        $this->assertFault(fn () => $this->soap()->getCustomerProfile($other->id), 'FORBIDDEN');
        $this->assertFault(fn () => $this->soap()->updateCustomerProfile($other->id, ['name' => 'X Y', 'email' => 'x@y.lk', 'phone' => '0771234567']), 'FORBIDDEN');
        $this->assertFault(fn () => $this->soap()->changeCustomerPassword($other->id, 'Password123', 'NewPassword1'), 'FORBIDDEN');
        $this->assertFault(fn () => $this->soap()->getCustomerOrders($other->id), 'FORBIDDEN');
        $this->assertFault(fn () => $this->soap()->getOrderDetails($order->id), 'FORBIDDEN');
        $this->assertFault(fn () => $this->soap()->placeOrder($other->id, 'No. 24, Galle Road, Colombo 03', '0771234567', 'Cash on Delivery'), 'FORBIDDEN');

        // Own data is fine.
        $this->assertSame($customer->email, $this->soap()->getCustomerProfile($customer->id)['email']);
        $this->assertSame([], $this->soap()->getCustomerOrders($customer->id));
    }

    public function test_profile_can_be_updated_through_the_website(): void
    {
        $customer = $this->customer(['password' => 'Secret123']);
        $taken = $this->customer(['email' => 'taken@example.com']);

        $this->actingAs($customer)->get('/profile')->assertOk()->assertSee($customer->email);

        $this->actingAs($customer)->put('/profile', ['name' => 'New Name', 'email' => 'new@example.com', 'phone' => '071 987 6543'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $customer->id, 'name' => 'New Name', 'email' => 'new@example.com', 'phone' => '0719876543']);

        $this->actingAs($customer)->put('/profile', ['name' => 'New Name', 'email' => 'taken@example.com', 'phone' => '0719876543'])
            ->assertSessionHas('error', 'This email address is already registered.');

        // Password change needs the current password.
        $this->actingAs($customer)->put('/profile/password', ['current_password' => 'wrong', 'password' => 'Brandnew123', 'password_confirmation' => 'Brandnew123'])
            ->assertSessionHas('error', 'The current password is incorrect.');
        $this->actingAs($customer)->put('/profile/password', ['current_password' => 'Secret123', 'password' => 'Brandnew123', 'password_confirmation' => 'Brandnew123'])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('Brandnew123', $customer->fresh()->password));
        $this->assertSame('taken@example.com', $taken->fresh()->email);
    }

    public function test_soap_console_shows_the_exchanged_xml(): void
    {
        $this->get('/soap-console')->assertOk()->assertSee('FoodItem getFoodById(int $foodId)')->assertSee('struct FoodItem');

        $this->postJson('/soap-console/run', ['operation' => 'getFoodById', 'value' => (string) $this->kottu->id])
            ->assertOk()
            ->assertJsonPath('fault', null)
            ->assertJsonPath('summary', '1 record returned')
            ->assertJsonPath('soapAction', 'urn:online-food-ordering#getFoodById')
            ->assertSee('Chicken Kottu');

        $this->postJson('/soap-console/run', ['operation' => 'getFoodById', 'value' => '999999'])
            ->assertOk()->assertJsonPath('fault.code', 'NOT_FOUND');

        // Only public catalogue operations may be run from the console.
        $this->postJson('/soap-console/run', ['operation' => 'getAllCustomers'])->assertStatus(422);
    }
}
