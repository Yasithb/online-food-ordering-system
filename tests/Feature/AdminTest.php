<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FoodItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->admin();
        $this->category = Category::factory()->create(['category_name' => 'Kottu']);
    }

    private function order(User $customer, FoodItem $food, int $quantity, string $status = 'Pending', ?string $date = null): Order
    {
        $order = Order::create([
            'order_number' => 'ORD-TEST-'.fake()->unique()->numerify('######'),
            'user_id' => $customer->id,
            'total_amount' => $food->price * $quantity,
            'delivery_address' => 'No. 24, Galle Road, Colombo 03',
            'contact_phone' => '0771234567',
            'payment_method' => 'Cash on Delivery',
            'payment_status' => 'Pending',
            'order_status' => $status,
            'order_date' => $date ?? now(),
        ]);
        $order->items()->create(['food_item_id' => $food->id, 'quantity' => $quantity, 'unit_price' => $food->price, 'subtotal' => $food->price * $quantity]);

        return $order;
    }

    // ---- Dashboard ---------------------------------------------------------

    public function test_dashboard_shows_statistics_from_the_database(): void
    {
        $food = FoodItem::factory()->create(['category_id' => $this->category->id, 'name' => 'Chicken Kottu', 'price' => 1000]);
        $customer = $this->customer(['name' => 'Kavindi Silva']);
        $order = $this->order($customer, $food, 3, 'Completed');           // 3000 - counts as sales
        $this->order($customer, $food, 1, 'Cancelled');                    // excluded from sales

        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Total customers')
            ->assertSee('LKR 3,000.00')
            ->assertSee($order->order_number)
            ->assertSee('Kavindi Silva')
            ->assertSee('Chicken Kottu')
            ->assertSee('3 sold');

        $stats = $this->actingAs($this->admin)->soap()->getDashboardStatistics();

        $this->assertSame(1, $stats['totalCustomers']);
        $this->assertSame(1, $stats['totalFoodItems']);
        $this->assertSame(2, $stats['totalOrders']);
        $this->assertSame(3000.0, $stats['totalSales']);
        $this->assertSame(1, collect($stats['statusSummary'])->firstWhere('status', 'Cancelled')['count']);
        $this->assertCount(7, $stats['dailySales']);
    }

    // ---- Categories ----------------------------------------------------------

    public function test_admin_can_add_update_and_delete_a_category(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', ['category_name' => 'Noodles', 'description' => 'Stir-fried noodles'])
            ->assertSessionHas('success');
        $noodles = Category::where('category_name', 'Noodles')->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/categories/{$noodles->id}", ['category_name' => 'Noodles & Pasta', 'description' => 'Updated'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('categories', ['id' => $noodles->id, 'category_name' => 'Noodles & Pasta', 'description' => 'Updated']);

        $this->actingAs($this->admin)->delete("/admin/categories/{$noodles->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $noodles->id]);
    }

    public function test_duplicate_or_empty_category_names_are_rejected(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', ['category_name' => 'Kottu'])
            ->assertSessionHas('error', 'A category with this name already exists.');

        $this->actingAs($this->admin)->post('/admin/categories', ['category_name' => ''])
            ->assertSessionHasErrors('category_name');

        $this->assertSame(1, Category::count());
    }

    public function test_category_with_food_items_cannot_be_deleted(): void
    {
        FoodItem::factory()->create(['category_id' => $this->category->id]);

        $this->actingAs($this->admin)->delete("/admin/categories/{$this->category->id}")->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $this->category->id]);
    }

    // ---- Food items ------------------------------------------------------------

    public function test_admin_can_add_a_food_item_with_an_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post('/admin/foods', [
            'name' => 'Cheese Kottu',
            'category_id' => $this->category->id,
            'description' => 'Loaded with cheese',
            'price' => '1350.50',
            'availability' => '1',
            'image' => UploadedFile::fake()->image('cheese-kottu.jpg', 600, 400),
        ])->assertRedirect('/admin/foods')->assertSessionHas('success');

        $food = FoodItem::where('name', 'Cheese Kottu')->firstOrFail();

        $this->assertSame('1350.50', $food->price);
        $this->assertSame($this->category->id, $food->category_id);
        $this->assertTrue($food->availability);
        $this->assertStringStartsWith('storage/foods/', $food->image);
        Storage::disk('public')->assertExists(substr($food->image, strlen('storage/')));

        $this->get('/menu')->assertSee('Cheese Kottu')->assertSee('LKR 1,350.50');
    }

    public function test_food_validation_rejects_bad_input(): void
    {
        Storage::fake('public');
        $valid = ['name' => 'Cheese Kottu', 'category_id' => $this->category->id, 'price' => '1350', 'availability' => '1'];

        $this->actingAs($this->admin)->post('/admin/foods', ['price' => '-5'] + $valid)->assertSessionHasErrors('price');
        $this->actingAs($this->admin)->post('/admin/foods', ['price' => 'cheap'] + $valid)->assertSessionHasErrors('price');
        $this->actingAs($this->admin)->post('/admin/foods', ['name' => ''] + $valid)->assertSessionHasErrors('name');
        $this->actingAs($this->admin)->post('/admin/foods', ['image' => UploadedFile::fake()->create('virus.exe', 10)] + $valid)->assertSessionHasErrors('image');

        // An unknown category passes the form but is refused by the SOAP service - and the upload is cleaned up.
        $this->actingAs($this->admin)->post('/admin/foods', ['category_id' => 999999, 'image' => UploadedFile::fake()->image('x.jpg')] + $valid)
            ->assertSessionHas('error', 'The selected category does not exist.');

        $this->assertSame(0, FoodItem::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_edit_a_food_item_and_its_price(): void
    {
        $food = FoodItem::factory()->create(['category_id' => $this->category->id, 'name' => 'Chicken Kottu', 'price' => 1100, 'image' => 'images/foods/chicken-kottu.svg']);
        $burgers = Category::factory()->create(['category_name' => 'Burgers']);

        $this->actingAs($this->admin)->get("/admin/foods/{$food->id}/edit")->assertOk()->assertSee('Chicken Kottu');

        $this->actingAs($this->admin)->put("/admin/foods/{$food->id}", [
            'name' => 'Chicken Kottu (Large)', 'category_id' => $burgers->id, 'description' => 'Bigger portion', 'price' => '1500', 'availability' => '0',
        ])->assertRedirect('/admin/foods');

        $food->refresh();
        $this->assertSame('Chicken Kottu (Large)', $food->name);
        $this->assertSame('1500.00', $food->price);
        $this->assertSame($burgers->id, $food->category_id);
        $this->assertFalse($food->availability);
        $this->assertSame('images/foods/chicken-kottu.svg', $food->image, 'The image is kept when no new file is uploaded.');
    }

    public function test_admin_can_toggle_food_availability(): void
    {
        $food = FoodItem::factory()->create(['category_id' => $this->category->id, 'name' => 'Chicken Kottu']);

        $this->actingAs($this->admin)->patchJson("/admin/foods/{$food->id}/availability")
            ->assertOk()->assertJson(['availability' => false, 'message' => '"Chicken Kottu" is now unavailable.']);
        $this->assertFalse($food->fresh()->availability);

        $this->actingAs($this->admin)->patchJson("/admin/foods/{$food->id}/availability")->assertJson(['availability' => true]);
        $this->assertTrue($food->fresh()->availability);
    }

    public function test_deleting_food_preserves_order_history(): void
    {
        $food = FoodItem::factory()->create(['category_id' => $this->category->id, 'name' => 'Chicken Kottu', 'price' => 1100]);
        $customer = $this->customer();
        $order = $this->order($customer, $food, 2, 'Completed');
        $this->addToCart($customer, $food, 1);

        $this->actingAs($this->admin)->delete("/admin/foods/{$food->id}")
            ->assertRedirect('/admin/foods')->assertSessionHas('success');

        $this->assertSoftDeleted('food_items', ['id' => $food->id]);
        $this->assertDatabaseCount('cart_items', 0);                       // removed from carts
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'food_item_id' => $food->id, 'quantity' => 2]);

        $this->get('/menu')->assertOk()->assertDontSee("menu/{$food->id}", false);   // gone from the menu
        $this->assertSame([], $this->soap()->searchFood('Chicken Kottu'));
        $this->get("/menu/{$food->id}")->assertNotFound();
        $this->actingAs($customer)->get("/orders/{$order->id}")->assertOk()->assertSee('Chicken Kottu');   // still in history
    }

    // ---- Orders, customers, reports ---------------------------------------------

    public function test_admin_can_view_and_filter_orders(): void
    {
        $food = FoodItem::factory()->create(['category_id' => $this->category->id, 'price' => 1000]);
        $customer = $this->customer(['name' => 'Kavindi Silva']);
        $pending = $this->order($customer, $food, 1, 'Pending', now()->toDateTimeString());
        $old = $this->order($customer, $food, 2, 'Completed', now()->subDays(10)->toDateTimeString());

        $this->actingAs($this->admin)->get('/admin/orders')
            ->assertOk()->assertSee($pending->order_number)->assertSee($old->order_number)->assertSee('Kavindi Silva');

        $this->actingAs($this->admin)->get('/admin/orders?status=Completed')
            ->assertSee($old->order_number)->assertDontSee($pending->order_number);

        $this->actingAs($this->admin)->get('/admin/orders?date_from='.now()->subDay()->toDateString().'&date_to='.now()->toDateString())
            ->assertSee($pending->order_number)->assertDontSee($old->order_number);

        $this->actingAs($this->admin)->get('/admin/orders?status=Nonsense')->assertSessionHasErrors('status');

        $this->actingAs($this->admin)->get("/admin/orders/{$pending->id}")
            ->assertOk()->assertSee($pending->order_number)->assertSee('Mark as Confirmed')->assertSee('Kavindi Silva');
    }

    public function test_admin_can_view_customers_without_sensitive_data(): void
    {
        $customer = $this->customer(['name' => 'Kavindi Silva', 'email' => 'kavindi@example.com']);

        $response = $this->actingAs($this->admin)->get('/admin/customers')
            ->assertOk()->assertSee('Kavindi Silva')->assertSee('kavindi@example.com')
            ->assertDontSee('mailto:'.$this->admin->email, false);   // administrators are not listed as customers

        $response->assertDontSee($customer->password);

        $this->actingAs($this->admin)->get('/admin/customers?q=nobody')->assertSee('No customers found');
    }

    public function test_admin_can_view_sales_reports(): void
    {
        $food = FoodItem::factory()->create(['category_id' => $this->category->id, 'name' => 'Chicken Kottu', 'price' => 1000]);
        $customer = $this->customer();
        $this->order($customer, $food, 2, 'Completed', now()->subDays(2)->toDateTimeString());
        $this->order($customer, $food, 4, 'Completed', now()->subDays(60)->toDateTimeString());

        $this->actingAs($this->admin)->get('/admin/reports')
            ->assertOk()->assertSee('LKR 2,000.00')->assertSee('Chicken Kottu');

        $this->actingAs($this->admin)->get('/admin/reports?date_from='.now()->subDays(90)->toDateString().'&date_to='.now()->toDateString())
            ->assertOk()->assertSee('LKR 6,000.00');

        $this->actingAs($this->admin)->get('/admin/reports?date_from=2026-02-01&date_to=2026-01-01')->assertSessionHasErrors('date_to');
    }
}
