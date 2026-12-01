<?php

namespace App\Services\Soap\Security;

use App\Exceptions\ServiceException;
use App\Models\Order;
use App\Models\User;

/**
 * Server-side authorization for SOAP operations.
 *
 * Every SOAP request may carry an <AuthHeader> SOAP header:
 *
 *   apiKey        proves the caller is the trusted website (shared secret
 *                 from SOAP_API_KEY in .env, compared in constant time);
 *   actingUserId  the signed-in user the website is acting for.
 *
 * The role of the acting user is always looked up in the database here, on
 * the server - nothing the browser sends can grant administrator rights.
 */
class SoapAccessGuard
{
    private bool $trusted = false;

    private ?int $actingUserId = null;

    private ?User $actor = null;

    public function setCredentials(mixed $apiKey, mixed $actingUserId): void
    {
        $expected = (string) config('soap.api_key');

        $this->trusted = $expected !== '' && is_string($apiKey) && hash_equals($expected, $apiKey);
        $this->actingUserId = is_numeric($actingUserId) ? (int) $actingUserId : null;
        $this->actor = null;
    }

    /** The caller must be the trusted website. */
    public function requireTrustedClient(): void
    {
        if (! $this->trusted) {
            throw ServiceException::unauthorized('This operation requires valid service credentials in the AuthHeader SOAP header.');
        }
    }

    /** The caller must be the trusted website acting for an existing user. */
    public function requireUser(): User
    {
        $this->requireTrustedClient();

        $this->actor ??= $this->actingUserId ? User::find($this->actingUserId) : null;

        return $this->actor
            ?? throw ServiceException::unauthorized('This operation must be performed on behalf of a signed-in user.');
    }

    /** The acting user must be the given customer, or an administrator. */
    public function requireCustomerAccess(mixed $customerId): User
    {
        $actor = $this->requireUser();

        if (! $actor->isAdmin() && $actor->id !== (int) $customerId) {
            throw ServiceException::forbidden('You are not allowed to access another customer\'s data.');
        }

        return $actor;
    }

    /** The acting user must own the order, or be an administrator. */
    public function requireOrderAccess(Order $order): User
    {
        $actor = $this->requireUser();

        if (! $actor->isAdmin() && $actor->id !== (int) $order->user_id) {
            throw ServiceException::forbidden('You are not allowed to access this order.');
        }

        return $actor;
    }

    public function requireAdmin(): User
    {
        $actor = $this->requireUser();

        if (! $actor->isAdmin()) {
            throw ServiceException::forbidden('Administrator privileges are required for this operation.');
        }

        return $actor;
    }
}
