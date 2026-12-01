<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\ServiceException;
use App\Models\FoodItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Concerns\ValidatesInput;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

class DashboardService
{
    use ValidatesInput;

    public function statistics(): array
    {
        $today = CarbonImmutable::today();
        $todayOrders = Order::whereBetween('order_date', [$today->startOfDay(), $today->endOfDay()]);

        return [
            'total_customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
            'total_food_items' => FoodItem::count(),
            'total_orders' => Order::count(),
            'total_sales' => (float) Order::countable()->sum('total_amount'),
            'pending_orders' => Order::where('order_status', OrderStatus::Pending->value)->count(),
            'today_orders' => (clone $todayOrders)->count(),
            'today_sales' => (float) (clone $todayOrders)->countable()->sum('total_amount'),
            'status_summary' => $this->statusSummary(),
            'popular_foods' => $this->popularFoods(5),
            'recent_orders' => Order::with('user')->withSum('items as item_count', 'quantity')
                ->orderByDesc('order_date')->orderByDesc('id')->limit(6)->get(),
            'daily_sales' => $this->dailySales($today->subDays(6), $today),
        ];
    }

    public function salesReport(mixed $dateFrom, mixed $dateTo): array
    {
        $data = $this->validate([
            'date_from' => trim((string) $dateFrom) ?: null,
            'date_to' => trim((string) $dateTo) ?: null,
        ], [
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d',
        ], [
            'date_from.date_format' => 'The start date must use the format YYYY-MM-DD.',
            'date_to.date_format' => 'The end date must use the format YYYY-MM-DD.',
        ]);

        $to = isset($data['date_to']) ? CarbonImmutable::parse($data['date_to']) : CarbonImmutable::today();
        $from = isset($data['date_from']) ? CarbonImmutable::parse($data['date_from']) : $to->subDays(29);

        if ($from->gt($to)) {
            throw ServiceException::validation('The end date must not be before the start date.');
        }
        if ($from->diffInDays($to) > 366) {
            throw ServiceException::validation('A report can cover at most one year.');
        }

        $inRange = Order::whereBetween('order_date', [$from->startOfDay(), $to->endOfDay()]);
        $countable = (clone $inRange)->countable();
        $orderCount = (clone $countable)->count();
        $sales = (float) (clone $countable)->sum('total_amount');

        return [
            'date_from' => $from->toDateString(),
            'date_to' => $to->toDateString(),
            'total_orders' => (clone $inRange)->count(),
            'completed_orders' => (clone $inRange)->where('order_status', OrderStatus::Completed->value)->count(),
            'cancelled_orders' => (clone $inRange)->where('order_status', OrderStatus::Cancelled->value)->count(),
            'total_sales' => $sales,
            'average_order_value' => $orderCount > 0 ? round($sales / $orderCount, 2) : 0.0,
            'status_summary' => $this->statusSummary($from, $to),
            'popular_foods' => $this->popularFoods(10, $from, $to),
            'daily_sales' => $this->dailySales($from, $to),
        ];
    }

    /** Number of orders in every status (zero-filled). */
    private function statusSummary(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $counts = Order::query()
            ->when($from && $to, fn ($query) => $query->whereBetween('order_date', [$from->startOfDay(), $to->endOfDay()]))
            ->selectRaw('order_status, COUNT(*) as aggregate')
            ->groupBy('order_status')
            ->pluck('aggregate', 'order_status');

        return array_map(
            fn (string $status) => ['status' => $status, 'count' => (int) ($counts[$status] ?? 0)],
            OrderStatus::values()
        );
    }

    /** Best-selling food items by units sold (cancelled orders excluded). */
    private function popularFoods(int $limit, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.order_status', '!=', OrderStatus::Cancelled->value)
            ->when($from && $to, fn ($query) => $query->whereBetween('orders.order_date', [$from->startOfDay(), $to->endOfDay()]))
            ->selectRaw('order_items.food_item_id, SUM(order_items.quantity) as quantity_sold, SUM(order_items.subtotal) as revenue')
            ->groupBy('order_items.food_item_id')
            ->orderByDesc('quantity_sold')
            ->limit($limit)
            ->get();

        $names = FoodItem::withTrashed()->whereIn('id', $rows->pluck('food_item_id'))->pluck('name', 'id');

        return $rows->map(fn ($row) => [
            'food_id' => (int) $row->food_item_id,
            'name' => $names[$row->food_item_id] ?? 'Removed item',
            'quantity_sold' => (int) $row->quantity_sold,
            'revenue' => (float) $row->revenue,
        ])->all();
    }

    /** One row per day in the range, including days without orders. */
    private function dailySales(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = Order::countable()
            ->whereBetween('order_date', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('DATE(order_date) as day, COUNT(*) as order_count, SUM(total_amount) as sales')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $days = [];
        foreach (CarbonPeriod::create($from, $to) as $date) {
            $day = $date->toDateString();
            $days[] = [
                'date' => $day,
                'order_count' => (int) ($rows[$day]->order_count ?? 0),
                'sales' => (float) ($rows[$day]->sales ?? 0),
            ];
        }

        return $days;
    }
}
