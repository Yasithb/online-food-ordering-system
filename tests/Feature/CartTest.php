<?php

namespace Tests\Feature;

use App\Exceptions\SoapServiceException;
use App\Models\FoodItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private FoodItem $kottu;

    private FoodItem $juice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = $this->customer();
        $this->kottu = FoodItem::factory()->create(['name' => 'Chicken Kottu', 'price' => 1100]);
        $this->juice = FoodItem::factory()->create(['name' => 'Fresh Orange Juice', 'price' => 450]);
    }

    public function test_guests_must_sign_in_before_using_the_cart(): void
    {
        $this->post('/cart/items', ['food_id' => $this->kottu->id])->assertRedirect('/login');
        $this->postJson('/cart/items', ['food_id' => $this->kottu->id])->assertUnauthorized();

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_customer_can_add_an_item(): void
    {
        $this->actingAs($this->customer)
            ->postJson('/cart/items', ['food_id' => $this->kottu->id, 'quantity' => 2])
            ->assertOk()
            ->assertJson([
                'message' => 'Chicken Kottu added to your cart.',
                'cartCount' => 2,
                'total' => 'LKR 2,200.00',
            ]);

        $this->assertDatabaseHas('cart_items', ['food_item_id' => $this->kottu->id, 'quantity' => 2]);
        $this->assertSame($this->customer->id, $this->customer->cart->user_id);
    }

    public function test_adding_the_same_item_again_increases_its_quantity(): void
    {
        $this->actingAs($this->customer)->postJson('/cart/items', ['food_id' => $this->kottu->id, 'quantity' => 1]);
        $this->actingAs($this->customer)->postJson('/cart/items', ['food_id' => $this->kottu->id, 'quantity' => 3])
            ->assertJsonPath('cartCount', 4);

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', ['food_item_id' => $this->kottu->id, 'quantity' => 4]);
    }

    public function test_add_to_cart_works_without_javascript(): void
    {
        $this->actingAs($this->customer)->from('/menu')
            ->post('/cart/items', ['food_id' => $this->kottu->id])
            ->assertRedirect('/menu')
            ->assertSessionHas('success', 'Chicken Kottu added to your cart.')
            ->assertSessionHas('cart_count', 1);
    }

    public function test_customer_can_update_quantity(): void
    {
        $this->addToCart($this->customer, $this->kottu, 1);
        $this->addToCart($this->customer, $this->juice, 1);

        $this->actingAs($this->customer)
            ->patchJson("/cart/items/{$this->kottu->id}", ['quantity' => 3])
            ->assertOk()
            ->assertJson(['cartCount' => 4, 'total' => 'LKR 3,750.00'])   // 3 x 1100 + 1 x 450
            ->assertJsonFragment(['foodId' => $this->kottu->id, 'quantity' => 3, 'subtotal' => 'LKR 3,300.00']);

        $this->assertDatabaseHas('cart_items', ['food_item_id' => $this->kottu->id, 'quantity' => 3]);
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $this->addToCart($this->customer, $this->kottu, 1);

        foreach ([0, -2, 51, 'abc', 1.5] as $quantity) {
            $this->actingAs($this->customer)
                ->patchJson("/cart/items/{$this->kottu->id}", ['quantity' => $quantity])
                ->assertStatus(422);
        }

        $this->actingAs($this->customer)->postJson('/cart/items', ['food_id' => $this->juice->id, 'quantity' => 0])->assertStatus(422);
        $this->actingAs($this->customer)->postJson('/cart/items', ['food_id' => 999999])->assertNotFound();

        $this->assertDatabaseHas('cart_items', ['food_item_id' => $this->kottu->id, 'quantity' => 1]);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_customer_can_remove_an_item(): void
    {
        $this->addToCart($this->customer, $this->kottu, 2);
        $this->addToCart($this->customer, $this->juice, 1);

        $this->actingAs($this->customer)
            ->deleteJson("/cart/items/{$this->kottu->id}")
            ->assertOk()
            ->assertJson(['cartCount' => 1, 'total' => 'LKR 450.00']);

        $this->assertDatabaseMissing('cart_items', ['food_item_id' => $this->kottu->id]);
        $this->assertDatabaseHas('cart_items', ['food_item_id' => $this->juice->id]);
    }

    public function test_customer_can_empty_the_cart(): void
    {
        $this->addToCart($this->customer, $this->kottu, 2);
        $this->addToCart($this->customer, $this->juice, 1);

        $this->actingAs($this->customer)->delete('/cart')->assertSessionHas('cart_count', 0);

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_cart_page_shows_totals_calculated_on_the_server(): void
    {
        $this->addToCart($this->customer, $this->kottu, 2);
        $this->addToCart($this->customer, $this->juice, 3);

        $this->actingAs($this->customer)->get('/cart')
            ->assertOk()
            ->assertSee('Chicken Kottu')
            ->assertSee('LKR 2,200.00')    // 2 x 1100
            ->assertSee('LKR 1,350.00')    // 3 x 450
            ->assertSee('LKR 3,550.00')    // total
            ->assertSee('Proceed to checkout');

        // A price change in the database is reflected immediately.
        $this->kottu->update(['price' => 1000]);
        $this->actingAs($this->customer)->get('/cart')->assertSee('LKR 3,350.00');
    }

    public function test_empty_cart_page(): void
    {
        $this->actingAs($this->customer)->get('/cart')->assertOk()->assertSee('Your cart is empty');
    }

    public function test_customer_cannot_access_another_customers_cart(): void
    {
        $other = $this->customer();
        $this->addToCart($other, $this->juice, 5);

        // Web: only ever my own cart, whatever I send.
        $this->actingAs($this->customer)->get('/cart')->assertDontSee('Fresh Orange Juice');
        $this->actingAs($this->customer)->deleteJson("/cart/items/{$this->juice->id}")->assertNotFound();
        $this->actingAs($this->customer)->postJson('/cart/items', ['food_id' => $this->kottu->id, 'customer_id' => $other->id]);

        // SOAP: the service itself refuses to return or change somebody else's cart.
        foreach ([
            fn () => $this->soap()->getCart($other->id),
            fn () => $this->soap()->addToCart($other->id, $this->kottu->id, 1),
            fn () => $this->soap()->clearCart($other->id),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Accessing another customer\'s cart must raise a SOAP Fault.');
            } catch (SoapServiceException $e) {
                $this->assertSame('FORBIDDEN', $e->errorCode);
            }
        }

        $this->assertSame(5, $other->cart->items()->sum('quantity'));
        $this->assertSame(1, $other->cart->items()->count());
        $this->assertSame(1, $this->customer->cart->items()->count());
    }

    public function test_administrators_do_not_have_a_cart(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/cart')->assertRedirect('/admin/dashboard');
        $this->actingAs($admin)->postJson('/cart/items', ['food_id' => $this->kottu->id])->assertForbidden();
    }
}
