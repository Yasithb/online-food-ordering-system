<?php

namespace Tests\Feature;

use App\Exceptions\SoapServiceException;
use App\Models\FoodItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private const CHECKOUT = [
        'delivery_address' => 'No. 24, Galle Road, Colombo 03',
        'contact_phone' => '077 123 4567',
        'payment_method' => 'Cash on Delivery',
    ];

    private User $customer;

    private FoodItem $kottu;

    private FoodItem $juice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = $this->customer();
        $this->kottu = FoodItem::factory()->create(['name' => 'Chicken Kottu', 'price' => 1100]);
        $this->juice = FoodItem::factory()->create(['name' => 'Fresh Orange Juice', 'price' => 450.50]);
    }

    /** Place an order through the website and return it. */
    private function placeOrder(?User $customer = null): Order
    {
        $customer ??= $this->customer;
        $this->addToCart($customer, $this->kottu, 2);
        $this->addToCart($customer, $this->juice, 3);

        $this->actingAs($customer)->post('/checkout', self::CHECKOUT)->assertSessionHasNoErrors();

        return Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
    }

    public function test_checkout_page_shows_the_order_summary(): void
    {
        $this->addToCart($this->customer, $this->kottu, 2);

        $this->actingAs($this->customer)->get('/checkout')
            ->assertOk()
            ->assertSee('Chicken Kottu')
            ->assertSee('LKR 2,200.00')
            ->assertSee('Cash on Delivery')
            ->assertSee($this->customer->email);
    }

    public function test_checkout_requires_a_non_empty_cart(): void
    {
        $this->actingAs($this->customer)->get('/checkout')->assertRedirect('/cart');

        $this->actingAs($this->customer)->from('/checkout')->post('/checkout', self::CHECKOUT)
            ->assertRedirect('/checkout')
            ->assertSessionHas('error', 'Your cart is empty. Add some food before placing an order.');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_can_place_an_order(): void
    {
        $order = $this->placeOrder();

        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{6}$/', $order->order_number);
        $this->assertSame($this->customer->id, $order->user_id);
        $this->assertSame('Pending', $order->order_status);
        $this->assertSame('Pending', $order->payment_status);
        $this->assertSame('Cash on Delivery', $order->payment_method);
        $this->assertSame('No. 24, Galle Road, Colombo 03', $order->delivery_address);
        $this->assertSame('0771234567', $order->contact_phone);
        $this->assertNotNull($order->order_date);

        // The customer receives a confirmation with the order number.
        $this->actingAs($this->customer)->get("/orders/{$order->id}/confirmation")
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Thank you');
    }

    public function test_order_total_is_calculated_correctly_on_the_server(): void
    {
        $this->addToCart($this->customer, $this->kottu, 2);    // 2 x 1100.00 = 2200.00
        $this->addToCart($this->customer, $this->juice, 3);    // 3 x  450.50 = 1351.50

        // Prices and totals sent by the browser are ignored.
        $this->actingAs($this->customer)->post('/checkout', self::CHECKOUT + [
            'total_amount' => 1, 'total' => 1, 'unit_price' => 1, 'price' => 1,
        ]);

        $this->assertSame('3551.50', Order::firstOrFail()->total_amount);
    }

    public function test_order_items_are_stored_correctly(): void
    {
        $order = $this->placeOrder();

        $this->assertCount(2, $order->items);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id, 'food_item_id' => $this->kottu->id, 'quantity' => 2, 'unit_price' => 1100.00, 'subtotal' => 2200.00,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id, 'food_item_id' => $this->juice->id, 'quantity' => 3, 'unit_price' => 450.50, 'subtotal' => 1351.50,
        ]);
    }

    public function test_order_keeps_the_price_paid_at_the_time_of_purchase(): void
    {
        $order = $this->placeOrder();

        $this->kottu->update(['price' => 9999]);

        $this->assertSame('1100.00', $order->items()->where('food_item_id', $this->kottu->id)->firstOrFail()->unit_price);
        $this->assertSame('3551.50', $order->fresh()->total_amount);
    }

    public function test_cart_is_cleared_after_a_successful_order(): void
    {
        $this->placeOrder();

        $this->assertDatabaseCount('cart_items', 0);
        $this->actingAs($this->customer)->get('/cart')->assertSee('Your cart is empty');
    }

    public function test_checkout_validates_delivery_details(): void
    {
        $this->addToCart($this->customer, $this->kottu, 1);

        $this->actingAs($this->customer)->post('/checkout', ['delivery_address' => '', 'contact_phone' => 'abc', 'payment_method' => 'Bitcoin'])
            ->assertSessionHasErrors(['delivery_address', 'contact_phone', 'payment_method']);

        $this->actingAs($this->customer)->post('/checkout', ['delivery_address' => 'Short'] + self::CHECKOUT)
            ->assertSessionHasErrors('delivery_address');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_failed_orders_roll_back(): void
    {
        $this->addToCart($this->customer, $this->kottu, 2);
        $this->addToCart($this->customer, $this->juice, 1);

        // Simulate a failure in the middle of the transaction: the order row has
        // already been inserted when saving its second line item blows up.
        $saved = 0;
        OrderItem::creating(function () use (&$saved) {
            if (++$saved === 2) {
                throw new RuntimeException('Simulated database failure');
            }
        });

        $response = $this->actingAs($this->customer)->post('/checkout', self::CHECKOUT);

        $response->assertStatus(500);
        $response->assertDontSee('Simulated database failure');   // internal details are never shown
        $this->assertSame(2, $saved);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('cart_items', 2);              // the cart is untouched
    }

    public function test_customer_can_view_their_orders(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->customer)->get('/orders')
            ->assertOk()->assertSee($order->order_number)->assertSee('LKR 3,551.50')->assertSee('1 in progress');

        $this->actingAs($this->customer)->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Chicken Kottu')
            ->assertSee('Order tracking')
            ->assertSee('No. 24, Galle Road, Colombo 03');

        $this->actingAs($this->customer)->getJson("/orders/{$order->id}/status")
            ->assertOk()->assertExactJson(['orderStatus' => 'Pending', 'paymentStatus' => 'Pending']);
    }

    public function test_customer_can_only_view_their_own_orders(): void
    {
        $order = $this->placeOrder();
        $intruder = $this->customer();

        $this->actingAs($intruder)->get('/orders')->assertOk()->assertDontSee($order->order_number);
        $this->actingAs($intruder)->get("/orders/{$order->id}")->assertForbidden()->assertDontSee($order->order_number);
        $this->actingAs($intruder)->get("/orders/{$order->id}/confirmation")->assertForbidden();
        $this->actingAs($intruder)->getJson("/orders/{$order->id}/status")->assertForbidden();
        $this->actingAs($intruder)->post("/orders/{$order->id}/cancel")->assertForbidden();

        $this->assertSame('Pending', $order->fresh()->order_status);
    }

    public function test_customer_can_cancel_a_pending_order_only(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->customer)->post("/orders/{$order->id}/cancel")->assertRedirect("/orders/{$order->id}");
        $this->assertSame('Cancelled', $order->fresh()->order_status);
        $this->assertSame('Cancelled', $order->fresh()->payment_status);

        $confirmed = $this->placeOrder();
        $confirmed->update(['order_status' => 'Confirmed']);

        $this->actingAs($this->customer)->from("/orders/{$confirmed->id}")->post("/orders/{$confirmed->id}/cancel")
            ->assertSessionHas('error');
        $this->assertSame('Confirmed', $confirmed->fresh()->order_status);
    }

    public function test_administrator_can_update_order_status(): void
    {
        $order = $this->placeOrder();
        $admin = $this->admin();

        foreach (['Confirmed', 'Preparing', 'Ready', 'Completed'] as $status) {
            $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => $status])
                ->assertSessionHas('success', "Order {$order->order_number} is now {$status}.");

            $this->assertSame($status, $order->fresh()->order_status);
        }

        // Cash on delivery is recorded as paid once the order is completed.
        $this->assertSame('Paid', $order->fresh()->payment_status);

        $this->actingAs($this->customer)->get("/orders/{$order->id}")->assertSee('Completed');
    }

    public function test_invalid_status_transitions_are_rejected(): void
    {
        $order = $this->placeOrder();
        $admin = $this->admin();

        // Pending -> Completed skips the workflow.
        $this->actingAs($admin)->from("/admin/orders/{$order->id}")
            ->patch("/admin/orders/{$order->id}/status", ['status' => 'Completed'])
            ->assertRedirect("/admin/orders/{$order->id}")
            ->assertSessionHas('error');

        // Not a status at all.
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'Teleported'])
            ->assertSessionHasErrors('status');

        $this->assertSame('Pending', $order->fresh()->order_status);

        // A closed order cannot be reopened.
        $order->update(['order_status' => 'Cancelled']);
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'Confirmed'])->assertSessionHas('error');
        $this->assertSame('Cancelled', $order->fresh()->order_status);
    }

    public function test_customers_cannot_change_the_status_of_an_order(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->customer)->patch("/admin/orders/{$order->id}/status", ['status' => 'Completed'])->assertForbidden();

        // ...not even by calling the SOAP operation for their own order.
        try {
            $this->soap()->updateOrderStatus($order->id, 'Completed');
            $this->fail('A customer must not be able to complete an order.');
        } catch (SoapServiceException $e) {
            $this->assertSame('FORBIDDEN', $e->errorCode);
        }

        $this->assertSame('Pending', $order->fresh()->order_status);
    }
}
