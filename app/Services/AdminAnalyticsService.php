<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Carbon;

class AdminAnalyticsService
{
    /**
     * Build 7-day order & revenue series plus order status breakdown for charts.
     *
     * @return array{
     *   daily_chart: list<array{date: string, label: string, orders: int, revenue: int}>,
     *   status_breakdown: array{completed: int, active: int, cancelled: int}
     * }
     */
    public function summary(): array
    {
        $start = now()->subDays(6)->startOfDay();

        $rows = Order::query()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders_count, SUM(CASE WHEN status = ? THEN total ELSE 0 END) as completed_revenue', [OrderStatus::Completed->value])
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $daily = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $key = $date->toDateString();
            $row = $rows->get($key);

            $daily[] = [
                'date' => $date->format('d M'),
                'label' => $dayNames[$date->dayOfWeek],
                'orders' => (int) ($row->orders_count ?? 0),
                'revenue' => (int) ($row->completed_revenue ?? 0),
            ];
        }

        $completed = Order::where('status', OrderStatus::Completed)->count();
        $active = Order::whereIn('status', [
            OrderStatus::Pending->value,
            OrderStatus::Confirmed->value,
            OrderStatus::Preparing->value,
            OrderStatus::ReadyForPickup->value,
        ])->count();
        $cancelled = Order::whereIn('status', [
            OrderStatus::Cancelled->value,
            OrderStatus::Expired->value,
        ])->count();

        return [
            'daily_chart' => $daily,
            'status_breakdown' => [
                'completed' => $completed,
                'active' => $active,
                'cancelled' => $cancelled,
            ],
        ];
    }
}
