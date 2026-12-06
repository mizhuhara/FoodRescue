<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\User;

class ImpactService
{
    /**
     * @return array{portions: int, orders: int, co2_kg: float, water_liters: int, money_saved: int, partners: int}
     */
    public function communityMetrics(): array
    {
        $portions = (int) OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Completed))
            ->sum('quantity');

        $orders = Order::query()
            ->where('status', OrderStatus::Completed)
            ->count();

        $moneySaved = (int) (Order::query()
            ->where('orders.status', OrderStatus::Completed)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->join('foods', 'order_items.food_id', '=', 'foods.id')
            ->selectRaw('SUM(CASE WHEN foods.original_price > order_items.unit_price THEN (foods.original_price - order_items.unit_price) * order_items.quantity ELSE 0 END) as saved')
            ->value('saved') ?? 0);

        return [
            'portions' => $portions,
            'orders' => $orders,
            'co2_kg' => round($portions * 2.5, 1),
            'water_liters' => $portions * 1000,
            'money_saved' => $moneySaved,
            'partners' => Partner::query()->where('status', PartnerStatus::Approved)->count(),
        ];
    }

    /**
     * @return array{portions: int, orders: int, total_spent: int, money_saved: int, co2_kg: float, water_liters: int, avg_rating: float, level: string, next_target: int, progress_pct: int}
     */
    public function customerMetrics(User $user): array
    {
        $portions = (int) ($user->orders()
            ->where('orders.status', OrderStatus::Completed)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->sum('order_items.quantity') ?? 0);

        $orders = $user->orders()
            ->where('status', OrderStatus::Completed)
            ->count();

        $totalSpent = (int) ($user->orders()
            ->where('status', OrderStatus::Completed)
            ->sum('total') ?? 0);

        $moneySaved = (int) ($user->orders()
            ->where('orders.status', OrderStatus::Completed)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->join('foods', 'order_items.food_id', '=', 'foods.id')
            ->selectRaw('SUM(CASE WHEN foods.original_price > order_items.unit_price THEN (foods.original_price - order_items.unit_price) * order_items.quantity ELSE 0 END) as saved')
            ->value('saved') ?? 0);

        $avgRating = $user->reviews()->average('rating');

        [$level, $nextTarget] = $this->resolveLevel($portions);

        return [
            'portions' => $portions,
            'orders' => $orders,
            'total_spent' => $totalSpent,
            'money_saved' => $moneySaved,
            'co2_kg' => round($portions * 2.5, 1),
            'water_liters' => $portions * 1000,
            'avg_rating' => $avgRating ? round((float) $avgRating, 2) : 0.0,
            'level' => $level,
            'next_target' => $nextTarget,
            'progress_pct' => min(100, (int) round(($portions / max(1, $nextTarget)) * 100)),
        ];
    }

    /**
     * @return array{food_rescued: int, orders_completed: int, revenue: int, co2_saved_kg: float, avg_rating: float}
     */
    public function partnerMetrics(Partner $partner): array
    {
        $foodRescued = (int) ($partner->orders()
            ->where('orders.status', OrderStatus::Completed)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->sum('order_items.quantity') ?? 0);

        $ordersCompleted = $partner->orders()
            ->where('status', OrderStatus::Completed)
            ->count();

        $revenue = (int) ($partner->orders()
            ->where('status', OrderStatus::Completed)
            ->sum('total') ?? 0);

        $avgRating = $partner->foods()
            ->join('reviews', 'foods.id', '=', 'reviews.food_id')
            ->average('reviews.rating');

        return [
            'food_rescued' => $foodRescued,
            'orders_completed' => $ordersCompleted,
            'revenue' => $revenue,
            'co2_saved_kg' => round($foodRescued * 2.5, 1),
            'avg_rating' => $avgRating ? round((float) $avgRating, 2) : 0.0,
        ];
    }

    /**
     * @return array{0: string, 1: int}
     */
    public function resolveLevel(int $portions): array
    {
        return match (true) {
            $portions >= 15 => ['Pahlawan Lingkungan Bali', 30],
            $portions >= 5 => ['Pejuang Zero Waste', 15],
            $portions >= 1 => ['Penyelamat Pangan', 5],
            default => ['Pemula', 3],
        };
    }
}
