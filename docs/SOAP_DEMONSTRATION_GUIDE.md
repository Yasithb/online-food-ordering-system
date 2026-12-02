# SOAP Demonstration Guide

How the Online Food Ordering System uses SOAP, and how to show it working.
Everything below is taken from the running application — the XML can be sent to the endpoint as it is.

Start the application first: `php artisan serve` (website on port 8000, SOAP server on port 8001).

---

## 1. SOAP architecture

```
┌──────────┐  HTTP   ┌─────────────────────────── Laravel website (port 8000) ───────────────────────────┐
│ Customer │ ──────► │ Route ─► Controller ─► FoodServiceClient ─► PHP SoapClient                         │
│ browser  │ ◄────── │ Blade view ◄─ PHP array ◄─ response normalizer ◄─────┐                             │
└──────────┘  HTML   └───────────────────────────────────────────────────────│─────────────────────────────┘
                                                                              │  SOAP 1.1 request / response
                                                                              │  (XML over HTTP POST)
                     ┌─────────────────────────── SOAP server (port 8001) ───▼─────────────────────────────┐
                     │ /soap/food-service ─► PHP SoapServer (WSDL) ─► FoodServiceHandler ─► Service classes │
                     │                                                                     ─► Eloquent      │
                     └───────────────────────────────────────────────────────────────────────────│──────────┘
                                                                                                  ▼
                                                                                         MySQL: online_food_ordering
```

The controllers of the website never query the food, cart or order tables themselves. They call the
SOAP client; only the SOAP server side talks to MySQL.

| Part | File | Technology |
|---|---|---|
| SOAP client | `app/Services/Soap/Clients/FoodServiceClient.php`, `SoapClientFactory.php` | PHP `SoapClient` |
| SOAP server | `app/Services/Soap/FoodOrderingSoapServer.php` | PHP `SoapServer` |
| Operations | `app/Services/Soap/Handlers/FoodServiceHandler.php` | one PHP method per operation |
| Business logic + database | `app/Services/*.php`, `app/Models/*.php` | service classes, Eloquent |
| Service contract | `app/Services/Soap/Contract/ServiceContract.php` | source of the WSDL |
| WSDL file | `public/wsdl/food-service.wsdl` | WSDL 1.1 |
| Endpoint | `routes/soap.php`, `app/Http/Controllers/Soap/SoapEndpointController.php` | Laravel route |

| Setting | Value |
|---|---|
| SOAP endpoint | `http://127.0.0.1:8001/soap/food-service` (HTTP POST) |
| WSDL | `http://127.0.0.1:8001/soap/food-service?wsdl` |
| SOAP version | 1.1 |
| Binding style | rpc / literal |
| Target namespace | `urn:online-food-ordering` |
| SOAPAction | `urn:online-food-ordering#<operationName>` |

---

## 2. Three ways to show SOAP working

| | How | What you see |
|---|---|---|
| **A. SOAP console** | <http://127.0.0.1:8000/soap-console> → choose `getFoodById` → **Send SOAP request** | request XML, response XML, duration, and the operations/types read from the WSDL |
| **B. SOAP inspector** | open any page (e.g. the menu) → click the black **SOAP** button in the corner | every SOAP call that was made to build that page, with its XML |
| **C. Terminal** | `php artisan soap:demo` | request XML, response XML and the PHP array Laravel receives |

The inspector is switched on with `SOAP_DEBUG_PANEL=true` in `.env`. The service key and passwords
are replaced by `********` in everything it displays.

---

## 3. Complete example: `getFoodById`

A customer opens the details page of a food item: <http://127.0.0.1:8000/menu/1>

### Step 1 — the WSDL describes the operation

From `public/wsdl/food-service.wsdl`:

```xml
<!-- messages: what goes in and what comes out -->
<message name="getFoodByIdRequest">
  <part name="foodId" type="xsd:int"/>
</message>
<message name="getFoodByIdResponse">
  <part name="return" type="tns:FoodItem"/>
</message>

<!-- portType: the abstract operation -->
<operation name="getFoodById">
  <documentation>Returns one food item by its ID. (Access: public)</documentation>
  <input message="tns:getFoodByIdRequest"/>
  <output message="tns:getFoodByIdResponse"/>
</operation>

<!-- binding: how it is sent (SOAP 1.1, rpc/literal) -->
<operation name="getFoodById">
  <soap:operation soapAction="urn:online-food-ordering#getFoodById" style="rpc"/>
  <input>
    <soap:body use="literal" namespace="urn:online-food-ordering"/>
    <soap:header message="tns:AuthHeader" part="AuthHeader" use="literal"/>
  </input>
  <output>
    <soap:body use="literal" namespace="urn:online-food-ordering"/>
  </output>
</operation>

<!-- the returned data type -->
<xsd:complexType name="FoodItem">
  <xsd:sequence>
    <xsd:element name="id" type="xsd:int"/>
    <xsd:element name="categoryId" type="xsd:int" minOccurs="0" nillable="true"/>
    <xsd:element name="categoryName" type="xsd:string" minOccurs="0" nillable="true"/>
    <xsd:element name="name" type="xsd:string"/>
    <xsd:element name="description" type="xsd:string" minOccurs="0" nillable="true"/>
    <xsd:element name="price" type="xsd:decimal"/>
    <xsd:element name="image" type="xsd:string" minOccurs="0" nillable="true"/>
    <xsd:element name="availability" type="xsd:boolean"/>
    <xsd:element name="totalSold" type="xsd:int"/>
  </xsd:sequence>
</xsd:complexType>

<!-- where the service lives -->
<service name="FoodOrderingService">
  <port name="FoodOrderingPort" binding="tns:FoodOrderingBinding">
    <soap:address location="http://127.0.0.1:8001/soap/food-service"/>
  </port>
</service>
```

`SoapClient::__getFunctions()` reads this as: `FoodItem getFoodById(int $foodId)`.

### Step 2 — the Laravel controller calls the SOAP client

`app/Http/Controllers/Customer/MenuController.php`

```php
public function show(int $foodId, FoodServiceClient $soap): View
{
    $food = $soap->getFoodById($foodId);
    // ...
    return view('customer.food-details', compact('food', 'related'));
}
```

`app/Services/Soap/Clients/FoodServiceClient.php`

```php
public function getFoodById(int $foodId): array
{
    return $this->call('getFoodById', [$foodId]);
}

public function call(string $operation, array $arguments = []): mixed
{
    $client = $this->soapClient();                       // new SoapClient($wsdlUrl, [...])
    $client->__setSoapHeaders($this->authHeader());

    try {
        $result = $client->__soapCall($operation, $arguments);   // <-- the SOAP request is sent here
    } catch (SoapFault $e) {
        $fault = $e;
    }
    // ... record the request/response XML, turn a SoapFault into a SoapServiceException ...

    return SoapResponseNormalizer::normalize($result);    // stdClass -> PHP array
}
```

### Step 3 — the SOAP request (XML sent by `SoapClient`)

```http
POST /soap/food-service HTTP/1.1
Host: 127.0.0.1:8001
Content-Type: text/xml; charset=utf-8
SOAPAction: "urn:online-food-ordering#getFoodById"
```

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"
                   xmlns:ns1="urn:online-food-ordering"
                   xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
  <SOAP-ENV:Header>
    <ns1:AuthHeader>
      <apiKey>********</apiKey>
      <actingUserId xsi:nil="true"/>
    </ns1:AuthHeader>
  </SOAP-ENV:Header>
  <SOAP-ENV:Body>
    <ns1:getFoodById>
      <foodId>1</foodId>
    </ns1:getFoodById>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

The header carries the website's service key and the signed-in user (nobody here, because the
visitor is a guest). `getFoodById` is a public operation, so the same request also works without the
header — that version is saved as [`examples/getFoodById-request.xml`](examples/getFoodById-request.xml).

### Step 4 — the SOAP server receives it and reads MySQL

`app/Http/Controllers/Soap/SoapEndpointController.php` passes the raw XML to the server:

```php
public function handle(Request $request, FoodOrderingSoapServer $server): Response
{
    $responseXml = $server->handle($request->getContent());

    // SOAP 1.1 over HTTP: faults are returned with status 500.
    return response($responseXml, $server->isFault($responseXml) ? 500 : 200, [
        'Content-Type' => 'text/xml; charset=utf-8',
    ]);
}
```

`app/Services/Soap/FoodOrderingSoapServer.php` uses PHP's `SoapServer`:

```php
$server = new SoapServer(config('soap.wsdl_path'), ['soap_version' => SOAP_1_1, /* ... */]);
$server->setObject($this->container->make(FoodServiceHandler::class));
$server->handle($requestXml);          // decodes the XML, calls the method, encodes the response
```

`app/Services/Soap/Handlers/FoodServiceHandler.php` — the method with the same name as the operation:

```php
public function getFoodById($foodId)
{
    return $this->run(fn () => Map::food($this->foods->find($foodId)));
}
```

`app/Services/FoodService.php` — the database access (Eloquent → MySQL, parameterized query):

```php
public function find(mixed $foodId): FoodItem
{
    $foodId = $this->requirePositiveId($foodId, 'food ID');

    return $this->query()->find($foodId)
        ?? throw ServiceException::notFound("Food item #{$foodId} was not found.");
}
```

`Map::food()` (`app/Services/Soap/Support/SoapTypeMapper.php`) converts the `FoodItem` model into
the `FoodItem` structure of the WSDL.

### Step 5 — the SOAP response (XML sent back by `SoapServer`)

```http
HTTP/1.1 200 OK
Content-Type: text/xml; charset=utf-8
```

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:online-food-ordering">
  <SOAP-ENV:Body>
    <ns1:getFoodByIdResponse>
      <return>
        <id>1</id>
        <categoryId>1</categoryId>
        <categoryName>Rice and Biryani</categoryName>
        <name>Chicken Fried Rice</name>
        <description>Wok-fried basmati rice with tender chicken, egg, carrot, leeks and a dash of soy sauce.</description>
        <price>950.00</price>
        <image>images/foods/chicken-fried-rice.jpg</image>
        <availability>true</availability>
        <totalSold>4</totalSold>
      </return>
    </ns1:getFoodByIdResponse>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

(`totalSold` depends on the orders in your database; 4 is the value right after seeding.)

### Step 6 — Laravel receives the result and the page shows it

`SoapClient` parses the XML; the client returns this PHP array to the controller:

```php
[
    'id' => 1, 'categoryId' => 1, 'categoryName' => 'Rice and Biryani', 'name' => 'Chicken Fried Rice',
    'description' => 'Wok-fried basmati rice with tender chicken, egg, carrot, leeks and a dash of soy sauce.',
    'price' => 950.0, 'image' => 'images/foods/chicken-fried-rice.jpg', 'availability' => true, 'totalSold' => 4,
]
```

`resources/views/customer/food-details.blade.php` displays it:

```blade
<h1 class="display-6 fw-bold mb-2">{{ $food['name'] }}</h1>
<div class="price fs-2 mb-3">{{ money($food['price']) }}</div>
```

Result in the browser at <http://127.0.0.1:8000/menu/1>: **Chicken Fried Rice — LKR 950.00**,
with its description, category, availability and an *Add to cart* button.

**Proof that the data comes from MySQL:** change the price of food item 1 in phpMyAdmin
(table `food_items`), reload the page or send the request again — the new price is returned.

---

## 4. SOAP Fault example

Ask for a food item that does not exist (`examples/getFoodById-fault-request.xml`, `foodId` = 9999).

```http
HTTP/1.1 500 Internal Server Error
Content-Type: text/xml; charset=utf-8
```

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/">
  <SOAP-ENV:Body>
    <SOAP-ENV:Fault>
      <faultcode>SOAP-ENV:Client</faultcode>
      <faultstring>Food item #9999 was not found.</faultstring>
      <detail>
        <errorCode>NOT_FOUND</errorCode>
      </detail>
    </SOAP-ENV:Fault>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

How it is produced (`FoodServiceHandler::run()`):

```php
try {
    return $operation();
} catch (ServiceException $e) {            // a business rule was broken -> faultcode "Client"
    throw new SoapFault('Client', $e->getMessage(), null, (object) ['errorCode' => $e->errorCode]);
} catch (Throwable $e) {                   // anything unexpected -> logged, generic faultcode "Server"
    Log::error('SOAP operation failed: '.$e->getMessage(), ['exception' => $e]);
    throw new SoapFault('Server', 'The service could not process the request. Please try again later.', null, (object) ['errorCode' => 'SERVER_ERROR']);
}
```

On the website, `SoapClient` throws a `SoapFault`; the client converts it into a
`SoapServiceException`, and `bootstrap/app.php` turns that into the right page —
<http://127.0.0.1:8000/menu/9999> shows a *Not found* page (HTTP 404).

| `errorCode` | `faultcode` | Meaning | Shown on the website as |
|---|---|---|---|
| `VALIDATION` | Client | invalid input (bad quantity, empty address, malformed request…) | message on the form (422) |
| `CONFLICT` | Client | not possible now (unavailable food, invalid status change…) | message on the form (409) |
| `NOT_FOUND` | Client | the record does not exist | 404 page |
| `UNAUTHORIZED` | Client | missing/wrong service key, or wrong login | login error / error page |
| `FORBIDDEN` | Client | not your data, or administrator only | 403 page |
| `SERVER_ERROR` | Server | unexpected error (details only in the log) | generic error page (500) |

More faults to try in the SOAP console or with curl:

| Request | `faultstring` |
|---|---|
| `getFoodById` with `foodId` 0 | The food ID must be a positive whole number. |
| `getFoodById` with `<foodId>abc</foodId>` | The value of "foodId" must be a whole number. |
| `<ns1:getFoodById/>` (no parameter) | Missing parameter "foodId" for operation getFoodById. |
| `<ns1:getAllCustomers/>` without `AuthHeader` | This operation requires valid service credentials in the AuthHeader SOAP header. |
| an unknown operation | Unknown operation "…". See the WSDL for the operations of this service… |

---

## 5. Sending the request yourself

Run these from the project folder while `php artisan serve` is running.

**Windows (Command Prompt)**

```bat
curl.exe -i -X POST http://127.0.0.1:8001/soap/food-service ^
     -H "Content-Type: text/xml; charset=utf-8" ^
     -H "SOAPAction: \"urn:online-food-ordering#getFoodById\"" ^
     --data-binary "@docs/examples/getFoodById-request.xml"
```

**macOS / Linux / Git Bash**

```bash
curl -i -X POST http://127.0.0.1:8001/soap/food-service \
     -H 'Content-Type: text/xml; charset=utf-8' \
     -H 'SOAPAction: "urn:online-food-ordering#getFoodById"' \
     --data-binary @docs/examples/getFoodById-request.xml
```

Use `getFoodById-fault-request.xml` for the fault. The expected answers are saved next to the
requests in `docs/examples/`.

**SoapUI / Postman** — create a SOAP project from the WSDL URL
`http://127.0.0.1:8001/soap/food-service?wsdl`; all 29 operations appear with generated sample
requests. The public food operations work immediately; the others need the `AuthHeader`.

**A stand-alone PHP client** (any PHP with the SOAP extension, no Laravel needed):

```php
<?php
$client = new SoapClient('http://127.0.0.1:8001/soap/food-service?wsdl', ['trace' => true]);

print_r($client->__getFunctions());        // the operations of the WSDL
print_r($client->getFoodById(1));          // stdClass with id, name, price, ...
echo $client->__getLastRequest();          // the request XML
echo $client->__getLastResponse();         // the response XML
```

---

## 6. Protected operations: the `AuthHeader`

Operations that read or change private data need the SOAP header declared in the WSDL:

```xml
<SOAP-ENV:Header>
  <ns1:AuthHeader>
    <apiKey>(value of SOAP_API_KEY in .env)</apiKey>
    <actingUserId>2</actingUserId>
  </ns1:AuthHeader>
</SOAP-ENV:Header>
```

- `apiKey` proves the caller is the website. It is stored only in `.env`.
- `actingUserId` is the signed-in user. The **server** loads this user from MySQL and checks the
  role and ownership (`app/Services/Soap/Security/SoapAccessGuard.php`):
  a customer may only use their own cart, profile and orders; `getAllCustomers`, `addFoodItem`,
  `getDashboardStatistics` etc. require the `admin` role.

PHP's `SoapServer` passes the header to `FoodServiceHandler::AuthHeader()` before it calls the
operation. Example of a write operation (customer 2 adds two portions of food item 5 to the cart):

```xml
<SOAP-ENV:Body>
  <ns1:addToCart>
    <customerId>2</customerId>
    <foodId>5</foodId>
    <quantity>2</quantity>
  </ns1:addToCart>
</SOAP-ENV:Body>
```

The response is the complete `Cart` (items, quantities, subtotals and total calculated on the
server), and a new row appears in the `cart_items` table.

---

## 7. All operations

| Operation | Returns | Access |
|---|---|---|
| `getFoodItems()` | `FoodItem[]` | public |
| `getFoodById(foodId)` | `FoodItem` | public |
| `getFoodByCategory(categoryId)` | `FoodItem[]` | public |
| `searchFood(keyword)` | `FoodItem[]` | public |
| `getCategories()` | `Category[]` | public |
| `registerCustomer(name, email, phone, password)` | `Customer` | service key |
| `loginCustomer(email, password)` | `Customer` | service key |
| `getCustomerProfile(customerId)` | `Customer` | the customer |
| `updateCustomerProfile(customerId, customerData)` | `Customer` | the customer |
| `changeCustomerPassword(customerId, currentPassword, newPassword)` | `OperationResult` | the customer |
| `getCart(customerId)` | `Cart` | the customer |
| `addToCart(customerId, foodId, quantity)` | `Cart` | the customer |
| `updateCartItem(customerId, foodId, quantity)` | `Cart` | the customer |
| `removeFromCart(customerId, foodId)` | `Cart` | the customer |
| `clearCart(customerId)` | `Cart` | the customer |
| `placeOrder(customerId, deliveryAddress, contactPhone, paymentMethod)` | `Order` | the customer |
| `getCustomerOrders(customerId)` | `Order[]` | the customer |
| `getOrderDetails(orderId)` | `Order` | owner or administrator |
| `updateOrderStatus(orderId, status)` | `Order` | administrator (a customer may only cancel their own pending order) |
| `getAllOrders(filter)` | `Order[]` | administrator |
| `addFoodItem(foodData)` / `updateFoodItem(foodData)` | `FoodItem` | administrator |
| `deleteFoodItem(foodId)` | `OperationResult` | administrator |
| `addCategory(categoryData)` / `updateCategory(categoryData)` | `Category` | administrator |
| `deleteCategory(categoryId)` | `OperationResult` | administrator |
| `getAllCustomers()` | `Customer[]` | administrator |
| `getDashboardStatistics()` | `DashboardStatistics` | administrator |
| `getSalesReport(dateFrom, dateTo)` | `SalesReport` | administrator |

"The customer" also admits an administrator. Lists (`X[]`) are sent as an `XArray` element
containing repeated `<item>` elements. The exact types are in the WSDL and can be printed with
`php artisan soap:demo --contract`.

**Which page uses which operation**

| Page | SOAP operations |
|---|---|
| Home | `getFoodItems`, `getCategories` |
| Menu / search / category | `getFoodItems` or `searchFood` or `getFoodByCategory`, `getCategories` |
| Food details | `getFoodById`, `getFoodByCategory` |
| Register / login | `registerCustomer` / `loginCustomer`, `getCart` |
| Cart | `getCart`, `addToCart`, `updateCartItem`, `removeFromCart`, `clearCart` |
| Checkout | `getCart`, `getCustomerProfile`, `placeOrder` |
| My orders / tracking | `getCustomerOrders`, `getOrderDetails`, `updateOrderStatus` (cancel) |
| Profile | `getCustomerProfile`, `updateCustomerProfile`, `changeCustomerPassword` |
| Admin dashboard / reports | `getDashboardStatistics` / `getSalesReport` |
| Admin food | `getFoodItems`, `getFoodById`, `addFoodItem`, `updateFoodItem`, `deleteFoodItem` |
| Admin categories | `getCategories`, `addCategory`, `updateCategory`, `deleteCategory` |
| Admin orders | `getAllOrders`, `getOrderDetails`, `updateOrderStatus` |
| Admin customers | `getAllCustomers` |

---

## 8. Keeping the WSDL and the code in step

The contract is written once, in `ServiceContract.php`. From it:

- `php artisan soap:generate-wsdl` writes `public/wsdl/food-service.wsdl`;
- `FoodServiceHandler` (server) and `FoodServiceClient` (client) each have one method per operation.

The automated test `SoapServiceTest::test_wsdl_can_be_loaded_by_soap_client_and_matches_the_server`
loads the WSDL with `SoapClient`, compares `__getFunctions()` with the contract and checks that the
handler has a method with the same name and the same parameters for every operation, so a mismatch
between the WSDL and the PHP code fails the test suite.
