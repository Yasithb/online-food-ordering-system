<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Services\Soap\Support\SoapResponseNormalizer;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_orders_follow_the_defined_workflow(): void
    {
        $this->assertTrue(OrderStatus::Pending->canTransitionTo(OrderStatus::Confirmed));
        $this->assertTrue(OrderStatus::Confirmed->canTransitionTo(OrderStatus::Preparing));
        $this->assertTrue(OrderStatus::Preparing->canTransitionTo(OrderStatus::Ready));
        $this->assertTrue(OrderStatus::Ready->canTransitionTo(OrderStatus::Completed));

        $this->assertFalse(OrderStatus::Pending->canTransitionTo(OrderStatus::Completed));
        $this->assertFalse(OrderStatus::Preparing->canTransitionTo(OrderStatus::Pending));
        $this->assertFalse(OrderStatus::Ready->canTransitionTo(OrderStatus::Cancelled));
    }

    public function test_completed_and_cancelled_orders_are_final(): void
    {
        $this->assertTrue(OrderStatus::Completed->isFinal());
        $this->assertTrue(OrderStatus::Cancelled->isFinal());
        $this->assertFalse(OrderStatus::Pending->isFinal());

        foreach (OrderStatus::cases() as $status) {
            $this->assertFalse(OrderStatus::Completed->canTransitionTo($status));
            $this->assertFalse(OrderStatus::Cancelled->canTransitionTo($status));
        }
    }

    public function test_all_six_statuses_exist(): void
    {
        $this->assertSame(['Pending', 'Confirmed', 'Preparing', 'Ready', 'Completed', 'Cancelled'], OrderStatus::values());
    }

    public function test_soap_responses_are_normalized_to_arrays(): void
    {
        $response = (object) [
            'customerId' => 7,
            'total' => '2350.00',
            'items' => (object) ['item' => [(object) ['name' => 'Kottu', 'unitPrice' => '1100.00', 'image' => null]]],
            'empty' => (object) [],
        ];

        $this->assertSame([
            'customerId' => 7,
            'total' => 2350.0,
            'items' => [['name' => 'Kottu', 'unitPrice' => 1100.0, 'image' => null]],
            'empty' => [],
        ], SoapResponseNormalizer::normalize($response));

        $this->assertSame([], SoapResponseNormalizer::normalize((object) []));
        $this->assertSame([['id' => 1]], SoapResponseNormalizer::normalize((object) ['item' => (object) ['id' => 1]]));
    }
}
