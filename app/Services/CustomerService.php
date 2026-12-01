<?php

namespace App\Services;

use App\Exceptions\ServiceException;
use App\Models\Order;
use App\Models\User;
use App\Services\Concerns\ValidatesInput;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CustomerService
{
    use ValidatesInput;

    public function register(mixed $name, mixed $email, mixed $phone, mixed $password): User
    {
        $data = $this->validate([
            'name' => trim((string) $name),
            'email' => strtolower(trim((string) $email)),
            'phone' => $this->normalizePhone($phone),
            'password' => (string) $password,
        ], [
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', self::PHONE_RULE],
            'password' => ['required', 'string', 'max:72', Password::min(8)->letters()->numbers()],
        ], $this->messages());

        // The "hashed" cast on the model hashes the password (bcrypt).
        return User::create($data + ['role' => User::ROLE_CUSTOMER]);
    }

    /**
     * Verify credentials. Works for customers and administrators; the caller
     * decides where to send the user based on the returned role.
     */
    public function login(mixed $email, mixed $password): User
    {
        $data = $this->validate([
            'email' => strtolower(trim((string) $email)),
            'password' => (string) $password,
        ], [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ServiceException::unauthorized('Invalid email address or password.');
        }

        return $user;
    }

    public function find(mixed $customerId): User
    {
        $customerId = $this->requirePositiveId($customerId, 'customer ID');

        return User::find($customerId)
            ?? throw ServiceException::notFound("Customer #{$customerId} was not found.");
    }

    public function updateProfile(mixed $customerId, array $data): User
    {
        $user = $this->find($customerId);

        $validated = $this->validate([
            'name' => trim((string) ($data['name'] ?? '')),
            'email' => strtolower(trim((string) ($data['email'] ?? ''))),
            'phone' => $this->normalizePhone($data['phone'] ?? ''),
        ], [
            'name' => 'required|string|min:2|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', self::PHONE_RULE],
        ], $this->messages());

        $user->update($validated);

        return $user;
    }

    public function changePassword(mixed $customerId, mixed $currentPassword, mixed $newPassword): void
    {
        $user = $this->find($customerId);

        if (! Hash::check((string) $currentPassword, $user->password)) {
            throw ServiceException::validation('The current password is incorrect.');
        }

        $data = $this->validate(['password' => (string) $newPassword], [
            'password' => ['required', 'string', 'max:72', Password::min(8)->letters()->numbers()],
        ], [], ['password' => 'new password']);

        if (Hash::check($data['password'], $user->password)) {
            throw ServiceException::validation('The new password must be different from the current password.');
        }

        $user->update(['password' => $data['password']]);
    }

    /** All customer accounts with their order count and total spend. */
    public function allCustomers(): Collection
    {
        return User::where('role', User::ROLE_CUSTOMER)
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($orders) => $orders->countable()], 'total_amount')
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get();
    }

    private function messages(): array
    {
        return [
            'email.unique' => 'This email address is already registered.',
            'phone.regex' => 'Please enter a valid phone number (9 to 15 digits).',
        ];
    }
}
