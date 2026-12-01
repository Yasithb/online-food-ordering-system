# FoodHub — Online Food Ordering System

A complete online food ordering website with a customer storefront and an administrator dashboard,
built with **Laravel 12, PHP, MySQL, Bootstrap 5** and a genuine **SOAP web service**
(PHP `SoapServer` + `SoapClient` + WSDL).

Every page of the website gets and changes its data through the SOAP service:

```
Browser ─► Laravel controller ─► PHP SoapClient ══ SOAP/XML over HTTP ══► PHP SoapServer ─► Service classes ─► MySQL
        ◄─   Blade view       ◄─   PHP arrays   ◄══════ SOAP response ══════◄  (WSDL contract)  ◄─  Eloquent  ◄─
```

- **SOAP demonstration guide:** [docs/SOAP_DEMONSTRATION_GUIDE.md](docs/SOAP_DEMONSTRATION_GUIDE.md)
- **WSDL file:** [public/wsdl/food-service.wsdl](public/wsdl/food-service.wsdl)

---

## 1. Features

**Customers** — register, sign in, browse categories, search (with live suggestions), filter and sort the
menu, view food details, add to cart without a page reload, change quantities, check out with Cash on
Delivery, receive an order number, view order history, track an order live, cancel a pending order,
edit their profile and change their password.

**Administrators** — dashboard with totals, sales chart, order-status chart, recent orders and popular
items; food management with image upload and a quick availability switch; category management;
order management with status/date filters and a validated status workflow; customer list; sales reports.

**SOAP** — 29 operations described by a WSDL, SOAP 1.1 over HTTP, SOAP Faults for every error, an
authentication header for protected operations, a browser **SOAP console** and a **SOAP inspector**
that shows the real request/response XML behind every page.

---

## 2. Requirements

| Software | Version | Notes |
|---|---|---|
| Windows 11 + [XAMPP](https://www.apachefriends.org/) | XAMPP with **PHP 8.2 or newer** | provides PHP, MySQL (MariaDB) and phpMyAdmin |
| [Composer](https://getcomposer.org/download/) | 2.x | PHP package manager |
| Visual Studio Code | any | editor |

Node.js is **not** required: Bootstrap, Bootstrap Icons and Chart.js are bundled in `public/vendor`,
so the site also works without an internet connection.

### Required PHP extensions

`soap`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` (to run the website) and
`pdo_sqlite`, `gd` (only for the automated tests).

---

## 3. Enable the SOAP extension in XAMPP

The SOAP extension is shipped with XAMPP but is switched off by default.

1. Open **XAMPP Control Panel → Apache → Config → PHP (php.ini)**
   (the file is `C:\xampp\php\php.ini`).
2. Find these lines and remove the leading `;` from each:

   ```ini
   extension=soap
   extension=gd
   extension=pdo_sqlite
   ```

   (`extension=pdo_mysql`, `mbstring`, `openssl` and `fileinfo` are normally enabled already.)
3. Save the file, then in the XAMPP Control Panel press **Stop** and **Start** next to **Apache**.

### Check that SOAP is really loaded — in both PHP environments

The PHP used on the command line (`php artisan serve`) and the PHP used by Apache are separate
programs and may read **different** `php.ini` files. Check both:

**Command line (this is the one `php artisan serve` uses)**

```bat
php --ini
php -r "var_dump(extension_loaded('soap'));"
php -m | findstr /i soap
```

`php --ini` prints the *Loaded Configuration File*; it should be `C:\xampp\php\php.ini`.
The second command must print `bool(true)`.
If `php` is "not recognized", add `C:\xampp\php` to the Windows **PATH** (or run `C:\xampp\php\php.exe`).
If a different `php.ini` is listed, another PHP installation comes first in your PATH — enable
`extension=soap` in *that* file, or move `C:\xampp\php` to the top of the PATH.

**Apache (only needed if you serve the project through XAMPP's Apache)**

Create `C:\xampp\htdocs\soapcheck.php` containing

```php
<?php var_dump(extension_loaded('soap')); echo php_ini_loaded_file();
```

open <http://localhost/soapcheck.php>, confirm it shows `bool(true)`, then delete the file.

---

## 4. Installation

Open a terminal (VS Code: *Terminal → New Terminal*) in the project folder.

```bat
:: 1. Install the PHP dependencies
composer install

:: 2. Create your environment file and application key
copy .env.example .env
php artisan key:generate
```

**3. Create the database.** Start **MySQL** in the XAMPP Control Panel, open
<http://localhost/phpmyadmin>, click **New**, enter the name `online_food_ordering`,
choose `utf8mb4_unicode_ci` and press **Create**.

**4. Configure `.env`.** The defaults already match a standard XAMPP installation:

```ini
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=online_food_ordering
DB_USERNAME=root
DB_PASSWORD=

# SOAP web service
SOAP_SERVER_HOST=127.0.0.1
SOAP_SERVER_PORT=8001
SOAP_ENDPOINT=http://127.0.0.1:8001/soap/food-service
SOAP_API_KEY=change-me-to-a-long-random-string     # any long random text
SOAP_DEBUG_PANEL=true                              # shows the SOAP inspector on every page
```

**5. Create the tables and sample data.**

```bat
php artisan migrate --seed
php artisan storage:link
```

`migrate --seed` creates all tables, 6 categories, 20 food items, the administrator account,
three demo customers and a few past orders. `storage:link` makes uploaded food images public
(if Windows refuses to create the link, run the terminal once *as administrator*).

To start again with a clean database at any time: `php artisan migrate:fresh --seed`.

---

## 5. Run the application

```bat
php artisan serve
```

```
INFO  SOAP server running on [http://127.0.0.1:8001/soap/food-service?wsdl].
INFO  Server running on [http://127.0.0.1:8000].
```

This one command starts **two** PHP processes: the website (SOAP client) on port **8000** and the
SOAP server on port **8001**. Stop both with `Ctrl+C`. ([Why two?](#why-two-processes))

| What | URL |
|---|---|
| Customer website | <http://127.0.0.1:8000> |
| Sign in / register | <http://127.0.0.1:8000/login> · <http://127.0.0.1:8000/register> |
| Admin dashboard | <http://127.0.0.1:8000/admin> (sign in as the administrator) |
| SOAP console | <http://127.0.0.1:8000/soap-console> |
| WSDL | <http://127.0.0.1:8001/soap/food-service?wsdl> |
| SOAP endpoint | `POST http://127.0.0.1:8001/soap/food-service` |

### Development accounts (created by the seeder)

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@foodhub.test` | `Admin@12345` |
| Customer | `customer@foodhub.test` | `Customer@123` |

The administrator credentials come from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env` — change them
before seeding if you wish. These accounts are for local development only; the login page shows
them only when `APP_ENV=local`. **Never use them on a public server.**

---

## 6. The SOAP web service

| | |
|---|---|
| Server | `app/Services/Soap/FoodOrderingSoapServer.php` (wraps PHP `SoapServer`) |
| Operations | `app/Services/Soap/Handlers/FoodServiceHandler.php` — one method per operation |
| Client | `app/Services/Soap/Clients/FoodServiceClient.php` (wraps PHP `SoapClient`) |
| Contract | `app/Services/Soap/Contract/ServiceContract.php` → `public/wsdl/food-service.wsdl` |
| Route | `routes/soap.php` — `GET ?wsdl` and `POST` on `/soap/food-service` |
| Style | SOAP 1.1, rpc/literal, namespace `urn:online-food-ordering` |

**Operations (29)**

| Group | Operations | Access |
|---|---|---|
| Food | `getFoodItems`, `getFoodById`, `getFoodByCategory`, `searchFood`, `getCategories` | public |
| Customer | `registerCustomer`, `loginCustomer` | service key |
| | `getCustomerProfile`, `updateCustomerProfile`, `changeCustomerPassword` | the customer |
| Cart | `getCart`, `addToCart`, `updateCartItem`, `removeFromCart`, `clearCart` | the customer |
| Orders | `placeOrder`, `getCustomerOrders`, `getOrderDetails`, `updateOrderStatus` | the customer / admin |
| Admin | `getAllOrders`, `addFoodItem`, `updateFoodItem`, `deleteFoodItem`, `addCategory`, `updateCategory`, `deleteCategory`, `getAllCustomers`, `getDashboardStatistics`, `getSalesReport` | administrator |

`changeCustomerPassword`, `getAllOrders` and `getSalesReport` were added to the required list
because the website needs them (password change, order filters, reports).

After changing the contract, regenerate the WSDL: `php artisan soap:generate-wsdl`.

### Security

- Protected operations require an `<AuthHeader>` SOAP header containing the service key
  (`SOAP_API_KEY`, kept in `.env`, compared in constant time) and the ID of the signed-in user.
- The SOAP server looks up that user's **role in the database** for every request: customers can
  only reach their own cart, profile and orders; administrator operations need the `admin` role.
  A direct call to the endpoint without the key is answered with a SOAP Fault.
- Passwords are stored as bcrypt hashes and are never part of any SOAP response.
- Errors are returned as SOAP Faults with a readable message; stack traces and SQL errors are
  written to `storage/logs/laravel.log` only.
- DTDs are rejected (XXE protection) and every request is validated before it is processed.

### <a name="why-two-processes"></a>Why two processes?

PHP's built-in development server handles **one request at a time**. While it is busy building a
page it cannot also answer the SOAP request that this page sends, so a single process would wait
for itself forever. `php artisan serve` therefore starts a second PHP server for the SOAP endpoint
(see `app/Console/Commands/ServeCommand.php`). Both run the same Laravel project.

Useful options: `php artisan serve --no-soap` (website only) and
`php artisan serve --port=8001 --no-soap` (SOAP server only, e.g. in a second terminal).

<details>
<summary>Running under XAMPP's Apache instead of <code>php artisan serve</code></summary>

This setup has not been tested for this project - `php artisan serve` is the supported way to run it.
Apache serves several requests in parallel, so no second process is needed. Put the project in
`C:\xampp\htdocs\online-food-ordering-system`, enable SOAP for Apache (section 3) and set in `.env`:

```ini
APP_URL=http://localhost/online-food-ordering-system/public
SOAP_ENDPOINT=http://localhost/online-food-ordering-system/public/soap/food-service
```

then run `php artisan soap:generate-wsdl` and open
<http://localhost/online-food-ordering-system/public>.
</details>

---

## 7. Testing

### Automated tests

```bat
php artisan test
```

108 tests cover authentication and roles, the food catalogue, the cart, checkout and orders
(including transaction rollback), the admin area and the SOAP service (WSDL, client/server round
trips, faults, access control).

The tests need **no running server and do not touch your MySQL data**: they use an in-memory SQLite
database, and the real `SoapClient` hands its XML directly to the real `SoapServer`
(`tests/Support/InProcessSoapClient.php`) — only the network hop is skipped.

### Testing the SOAP client and server by hand

With `php artisan serve` running:

1. **In the browser** — open the [SOAP console](http://127.0.0.1:8000/soap-console), pick
   `getFoodById`, press *Send SOAP request* and read the request and response XML.
   Enter `9999` to see a SOAP Fault.
2. **On any page** — click the black **SOAP** button in the corner to see the SOAP calls that
   produced that page.
3. **In a second terminal**

   ```bat
   php artisan soap:demo            :: getFoodById(1) - prints request XML, response XML and the result
   php artisan soap:demo 9999       :: SOAP Fault example
   php artisan soap:demo --contract :: SoapClient::__getFunctions() and __getTypes()
   ```
4. **With curl** (included in Windows 11) or SoapUI/Postman

   ```bat
   curl.exe -X POST http://127.0.0.1:8001/soap/food-service ^
        -H "Content-Type: text/xml; charset=utf-8" ^
        -H "SOAPAction: \"urn:online-food-ordering#getFoodById\"" ^
        --data-binary "@docs/examples/getFoodById-request.xml"
   ```

More detail and the expected output are in the
[SOAP demonstration guide](docs/SOAP_DEMONSTRATION_GUIDE.md).

---

## 8. Authentication and roles

- One `users` table with a `role` column (`customer` or `admin`). Registration always creates a
  customer; the only administrator is created by the seeder.
- Sign-in: the login form calls the SOAP operation `loginCustomer`, which verifies the bcrypt
  hash. On success Laravel starts a normal session (`Auth::loginUsingId`), regenerates the session
  ID and redirects by role.
- Route protection (`routes/web.php`): `auth` + `customer` middleware for cart, checkout, orders and
  profile; `auth` + `admin` middleware (`app/Http/Middleware/EnsureUserIsAdmin.php`) for `/admin/*`.
- The same rules are enforced a second time inside the SOAP service (`SoapAccessGuard`), so they
  cannot be bypassed by calling the web service directly.
- All forms are protected by Laravel's CSRF token; login and registration are rate limited.

---

## 9. Database

Database `online_food_ordering`, created by the migrations in `database/migrations`.

| Table | Purpose | Key rules |
|---|---|---|
| `users` | customers and administrators | unique `email`, `role` enum |
| `categories` | food categories | unique `category_name` |
| `food_items` | the menu | FK `category_id`, `price >= 0`, soft deletes |
| `carts` | one cart per user | unique FK `user_id` |
| `cart_items` | food in a cart | unique (`cart_id`, `food_item_id`), `quantity > 0` |
| `orders` | placed orders | unique `order_number`, FK `user_id`, `total_amount >= 0` |
| `order_items` | lines of an order | FKs, `quantity > 0`, price at time of purchase |

Order history is permanent: food items are *soft deleted* (hidden from the menu, still linked to old
orders), users with orders cannot be deleted, and a category can only be deleted when it is empty.

Placing an order (`app/Services/OrderService.php`) runs in one database transaction: the cart is
read and locked, every item is checked for availability, prices are read from the database, the
total is calculated on the server, the order and its lines are saved and the cart is emptied —
or everything is rolled back.

---

## 10. Project structure

```
app/
  Console/Commands/        serve (starts the SOAP server), soap:generate-wsdl, soap:demo
  Enums/OrderStatus.php    the six statuses and the allowed transitions
  Http/Controllers/        Customer/, Admin/, Auth/, Soap/  - thin: validate, call the SOAP client, return a view
  Http/Middleware/         EnsureUserIsAdmin, EnsureUserIsCustomer
  Models/                  User, Category, FoodItem, Cart, CartItem, Order, OrderItem
  Services/                FoodService, CategoryService, CustomerService, CartService, OrderService, DashboardService
  Services/Soap/
    Contract/              ServiceContract (operations + types) and WsdlGenerator
    Handlers/              FoodServiceHandler - the SOAP operations
    Clients/               FoodServiceClient, SoapClientFactory
    Security/              SoapAccessGuard (AuthHeader, roles, ownership)
    Support/               request validator, type mapper, response normalizer
    FoodOrderingSoapServer.php
config/soap.php            SOAP settings (read from .env)
database/                  migrations, factories, seeders
public/wsdl/               food-service.wsdl
public/css, public/js      site.css, admin.css, site.js, admin.js
public/vendor/             Bootstrap 5, Bootstrap Icons, Chart.js (local copies)
resources/views/           layouts/, customer/, admin/, auth/, soap/, components/, partials/, errors/
routes/web.php             website routes        routes/soap.php   SOAP endpoint
storage/app/public/foods   uploaded food images
tests/                     Feature/ and Unit/ tests, Support/ (in-process SOAP transport)
docs/                      SOAP demonstration guide and example XML messages
```

---

## 11. Troubleshooting

| Problem | Solution |
|---|---|
| Page says **"Service temporarily unavailable"** | The SOAP server is not running. Start the app with `php artisan serve` (not `--no-soap`) and check that port 8001 is free. |
| `Class "SoapClient" not found` / `Class "SoapServer" not found` | The SOAP extension is not enabled for this PHP — see section 3. |
| `SQLSTATE[HY000] [2002]` or `[1049] Unknown database` | Start MySQL in XAMPP and create the `online_food_ordering` database (section 4). |
| `could not find driver` | Enable `extension=pdo_mysql` (website) or `extension=pdo_sqlite` (tests) in `php.ini`. |
| Uploaded images do not appear | Run `php artisan storage:link`. |
| "The SOAP server could not be started" | Another program uses port 8001. Change `SOAP_SERVER_PORT` and `SOAP_ENDPOINT` in `.env`, then run `php artisan soap:generate-wsdl`. |
| Changes to `.env` are ignored | Run `php artisan config:clear` and restart `php artisan serve`. |
| Tests fail with "GD extension is not installed" | Enable `extension=gd` in `php.ini`. |
