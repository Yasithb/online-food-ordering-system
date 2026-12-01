<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\FoodItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo customers and a handful of past orders so the dashboard, reports and
 * "popular food" sections have something to show on a fresh installation.
 * Skipped when orders already exist, so re-seeding never duplicates data.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $demo = config('foodhub.demo_customer');

        $customers = [
            User::updateOrCreate(['email' => $demo['email']], [
                'name' => $demo['name'], 'phone' => '0771234567', 'password' => $demo['password'], 'role' => User::ROLE_CUSTOMER,
            ]),
            User::updateOrCreate(['email' => 'kavindi@foodhub.test'], [
                'name' => 'Kavindi Silva', 'phone' => '0719876543', 'password' => $demo['password'], 'role' => User::ROLE_CUSTOMER,
            ]),
            User::updateOrCreate(['email' => 'ashan@foodhub.test'], [
                'name' => 'Ashan Fernando', 'phone' => '0755551234', 'password' => $demo['password'], 'role' => User::ROLE_CUSTOMER,
            ]),
        ];

        if (Order::exists()) {
            return;
        }

        $foods = FoodItem::all()->keyBy('name');
        $addresses = [
            'No. 24, Galle Road, Colombo 03',
            '15/2, Peradeniya Road, Kandy',
            '78, Lake Drive, Kurunegala',
        ];

        // [days ago, customer index, status, [food name => quantity]]
        $orders = [
            [6, 0, 'Completed', ['Chicken Biryani' => 2, 'Fresh Orange Juice' => 2]],
            [6, 1, 'Completed', ['Cheese Kottu' => 1, 'Iced Milo' => 1]],
            [5, 2, 'Completed', ['Chicken Pizza' => 1, 'Chocolate Cake' => 2]],
            [4, 0, 'Completed', ['Chicken Kottu' => 2, 'Faluda' => 2]],
            [4, 1, 'Cancelled', ['Beef Cheese Burger' => 1]],
            [3, 2, 'Completed', ['Chicken Fried Rice' => 3, 'Watalappan' => 3]],
            [2, 0, 'Completed', ['Chicken Burger' => 2, 'Mango Lassi' => 2]],
            [2, 1, 'Completed', ['Chicken Biryani' => 1, 'Chocolate Biscuit Pudding' => 1]],
            [1, 2, 'Completed', ['Margherita Pizza' => 1, 'Chicken Kottu' => 1, 'Fresh Orange Juice' => 2]],
            [1, 0, 'Completed', ['Cheese Kottu' => 2]],
            [0, 1, 'Preparing', ['Chicken Biryani' => 2, 'Faluda' => 1]],
            [0, 2, 'Confirmed', ['Devilled Sausage Pizza' => 1, 'Iced Milo' => 2]],
            [0, 0, 'Pending', ['Chicken Fried Rice' => 1, 'Chocolate Cake' => 1]],
        ];

        foreach ($orders as $index => [$daysAgo, $customerIndex, $status, $items]) {
            $date = now()->subDays($daysAgo)->setTime(11 + ($index % 9), ($index * 7) % 60);
            if ($date->isFuture()) {
                $date = now()->subMinutes(5 * (count($orders) - $index));
            }

            $lines = [];
            $total = 0;
            foreach ($items as $name => $quantity) {
                $food = $foods[$name];
                $subtotal = (float) $food->price * $quantity;
                $total += $subtotal;
                $lines[] = ['food_item_id' => $food->id, 'quantity' => $quantity, 'unit_price' => $food->price, 'subtotal' => $subtotal];
            }

            $order = Order::create([
                'order_number' => sprintf('ORD-%s-DEMO%02d', $date->format('Ymd'), $index + 1),
                'user_id' => $customers[$customerIndex]->id,
                'total_amount' => $total,
                'delivery_address' => $addresses[$customerIndex],
                'contact_phone' => $customers[$customerIndex]->phone,
                'payment_method' => Order::PAYMENT_METHODS[0],
                'payment_status' => match ($status) {
                    OrderStatus::Completed->value => Order::PAYMENT_PAID,
                    OrderStatus::Cancelled->value => Order::PAYMENT_CANCELLED,
                    default => Order::PAYMENT_PENDING,
                },
                'order_status' => $status,
                'order_date' => $date,
            ]);

            $order->items()->createMany($lines);
        }
    }
}
