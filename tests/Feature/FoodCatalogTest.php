<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FoodItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoodCatalogTest extends TestCase
{
    use RefreshDatabase;

    private Category $kottu;

    private Category $drinks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kottu = Category::factory()->create(['category_name' => 'Kottu']);
        $this->drinks = Category::factory()->create(['category_name' => 'Beverages']);

        FoodItem::factory()->create(['category_id' => $this->kottu->id, 'name' => 'Chicken Kottu', 'price' => 1100]);
        FoodItem::factory()->create(['category_id' => $this->kottu->id, 'name' => 'Cheese Kottu', 'price' => 1350]);
        FoodItem::factory()->create(['category_id' => $this->drinks->id, 'name' => 'Fresh Orange Juice', 'price' => 450]);
    }

    public function test_home_page_shows_food_and_categories_from_the_database(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Chicken Kottu')
            ->assertSee('Beverages')
            ->assertSee('LKR 1,100.00');
    }

    public function test_food_list_can_be_retrieved(): void
    {
        $this->get('/menu')
            ->assertOk()
            ->assertSee('Chicken Kottu')
            ->assertSee('Cheese Kottu')
            ->assertSee('Fresh Orange Juice')
            ->assertSee('3 dishes found');
    }

    public function test_menu_reflects_changes_in_the_database(): void
    {
        $this->get('/menu')->assertDontSee('Mango Lassi');

        FoodItem::factory()->create(['category_id' => $this->drinks->id, 'name' => 'Mango Lassi']);

        $this->get('/menu')->assertSee('Mango Lassi');
    }

    public function test_food_details_can_be_retrieved(): void
    {
        $food = FoodItem::where('name', 'Chicken Kottu')->firstOrFail();

        $this->get("/menu/{$food->id}")
            ->assertOk()
            ->assertSee('Chicken Kottu')
            ->assertSee('LKR 1,100.00')
            ->assertSee('Add to cart')
            ->assertSee('Cheese Kottu');   // "you may also like" from the same category
    }

    public function test_unknown_food_shows_a_not_found_page(): void
    {
        $this->get('/menu/999999')->assertNotFound();
    }

    public function test_category_filtering_works(): void
    {
        $this->get('/menu?category='.$this->kottu->id)
            ->assertOk()
            ->assertSee('Chicken Kottu')
            ->assertSee('Cheese Kottu')
            ->assertDontSee('Fresh Orange Juice');

        $this->get('/menu?category=999999')->assertNotFound();
    }

    public function test_search_works(): void
    {
        $this->get('/menu?q=orange')
            ->assertOk()
            ->assertSee('Fresh Orange Juice')
            ->assertDontSee('Chicken Kottu');

        $this->get('/menu?q=pizza')->assertOk()->assertSee('No food found');

        // Search combined with a category
        $this->get('/menu?q=kottu&category='.$this->drinks->id)->assertSee('No food found');
    }

    public function test_search_treats_wildcards_as_plain_text(): void
    {
        $this->get('/menu?q=%25')->assertOk()->assertSee('No food found');
    }

    public function test_live_search_suggestions_return_json(): void
    {
        $this->getJson('/menu/suggest?q=kot')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Chicken Kottu', 'price' => 'LKR 1,100.00']);

        $this->getJson('/menu/suggest?q=k')->assertOk()->assertJsonCount(0);
    }

    public function test_menu_can_be_sorted_by_price(): void
    {
        $this->get('/menu?sort=price_asc')
            ->assertSeeInOrder(['Fresh Orange Juice', 'Chicken Kottu', 'Cheese Kottu']);

        $this->get('/menu?sort=price_desc')
            ->assertSeeInOrder(['Cheese Kottu', 'Chicken Kottu', 'Fresh Orange Juice']);
    }

    public function test_unavailable_food_is_shown_but_cannot_be_added_to_the_cart(): void
    {
        $food = FoodItem::factory()->unavailable()->create(['category_id' => $this->kottu->id, 'name' => 'Seafood Kottu']);
        $customer = $this->customer();

        $this->get('/menu')->assertSee('Seafood Kottu')->assertSee('Unavailable');
        $this->get("/menu/{$food->id}")->assertSee('Not available right now')->assertDontSee('id="quantity"', false);

        $this->actingAs($customer)->postJson('/cart/items', ['food_id' => $food->id, 'quantity' => 1])
            ->assertStatus(409)
            ->assertJsonPath('message', '"Seafood Kottu" is currently unavailable and cannot be added to the cart.');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_unavailable_food_cannot_be_ordered(): void
    {
        $food = FoodItem::where('name', 'Chicken Kottu')->firstOrFail();
        $customer = $this->customer();
        $this->addToCart($customer, $food, 2);

        // The item becomes unavailable while it is sitting in the cart.
        $food->update(['availability' => false]);

        $this->actingAs($customer)->from('/checkout')->post('/checkout', [
            'delivery_address' => 'No. 24, Galle Road, Colombo 03',
            'contact_phone' => '0771234567',
            'payment_method' => 'Cash on Delivery',
        ])->assertRedirect('/checkout')->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }
}
