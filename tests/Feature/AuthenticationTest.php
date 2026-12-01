<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_PAGES = [
        '/admin/dashboard', '/admin/foods', '/admin/foods/create', '/admin/categories',
        '/admin/orders', '/admin/customers', '/admin/reports',
    ];

    private function registrationData(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Nimal Perera',
            'email' => 'nimal@example.com',
            'phone' => '0771234567',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ];
    }

    public function test_login_and_registration_pages_load(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->get('/register')->assertOk()->assertSee('Create your account');
    }

    public function test_customer_registration_succeeds(): void
    {
        $this->post('/register', $this->registrationData())
            ->assertRedirect('/menu')
            ->assertSessionHas('success');

        $user = User::where('email', 'nimal@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('customer', $user->role);
        $this->assertSame('0771234567', $user->phone);
        $this->assertNotSame('Secret123', $user->password, 'The password must not be stored in plain text.');
        $this->assertTrue(Hash::check('Secret123', $user->password));
    }

    public function test_duplicate_email_registration_fails(): void
    {
        $this->customer(['email' => 'nimal@example.com']);

        $this->from('/register')->post('/register', $this->registrationData())
            ->assertRedirect('/register')
            ->assertSessionHas('error', 'This email address is already registered.');

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_registration_rejects_a_weak_password_and_invalid_email(): void
    {
        $this->post('/register', $this->registrationData(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');

        $this->post('/register', $this->registrationData(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, User::count());
    }

    public function test_nobody_can_register_as_an_administrator(): void
    {
        $this->post('/register', $this->registrationData(['role' => 'admin']));

        $this->assertSame('customer', User::firstOrFail()->role);
    }

    public function test_valid_login_succeeds(): void
    {
        $customer = $this->customer(['email' => 'nimal@example.com', 'password' => 'Secret123']);

        $this->post('/login', ['email' => 'nimal@example.com', 'password' => 'Secret123'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($customer);
    }

    public function test_invalid_login_fails(): void
    {
        $this->customer(['email' => 'nimal@example.com', 'password' => 'Secret123']);

        $this->from('/login')->post('/login', ['email' => 'nimal@example.com', 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Invalid email address or password.']);

        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'Secret123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_administrator_login_goes_to_the_dashboard(): void
    {
        $admin = $this->admin(['email' => 'admin@example.com', 'password' => 'Admin12345']);

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'Admin12345'])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs($this->customer())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    #[DataProvider('adminPages')]
    public function test_guests_are_redirected_to_login_from_admin_routes(string $page): void
    {
        $this->get($page)->assertRedirect('/login');
    }

    #[DataProvider('adminPages')]
    public function test_customers_cannot_access_admin_routes(string $page): void
    {
        $this->actingAs($this->customer())->get($page)->assertForbidden();
    }

    #[DataProvider('adminPages')]
    public function test_administrators_can_access_admin_routes(string $page): void
    {
        $this->actingAs($this->admin())->get($page)->assertOk();
    }

    public function test_customers_cannot_modify_data_through_admin_requests(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->post('/admin/categories', ['category_name' => 'Hacked'])->assertForbidden();
        $this->actingAs($customer)->delete('/admin/foods/1')->assertForbidden();
        $this->actingAs($customer)->patch('/admin/orders/1/status', ['status' => 'Completed'])->assertForbidden();

        $this->assertDatabaseMissing('categories', ['category_name' => 'Hacked']);
    }

    public function test_guests_cannot_open_customer_pages(): void
    {
        foreach (['/cart', '/checkout', '/orders', '/profile'] as $page) {
            $this->get($page)->assertRedirect('/login');
        }
    }

    public static function adminPages(): array
    {
        return array_combine(self::ADMIN_PAGES, array_map(fn (string $page) => [$page], self::ADMIN_PAGES));
    }
}
