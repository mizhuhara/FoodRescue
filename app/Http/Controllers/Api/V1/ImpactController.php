<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ImpactController extends Controller
{
    public function customerImpact(): JsonResponse
    {
        $user = request()->user();

        $foodCount = (int) ($user->orders()
            ->where('orders.status', OrderStatus::Completed)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->sum('order_items.quantity') ?? 0);

        $ordersCount = $user->orders()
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

        [$level, $nextTarget] = $this->resolveLevel($foodCount);

        $communityPortions = (int) OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Completed))
            ->sum('quantity');

        return ApiResponse::success([
            'food_rescued' => $foodCount,
            'orders_completed' => $ordersCount,
            'total_spent' => $totalSpent,
            'money_saved' => $moneySaved,
            'co2_saved_kg' => round($foodCount * 2.5, 1),
            'water_saved_liters' => $foodCount * 1000,
            'avg_rating' => $avgRating ? round((float) $avgRating, 2) : 0,
            'level' => $level,
            'next_level_target' => $nextTarget,
            'community' => [
                'total_portions_rescued' => $communityPortions,
                'total_co2_saved_kg' => round($communityPortions * 2.5, 1),
                'total_partners' => Partner::query()->where('status', PartnerStatus::Approved)->count(),
            ],
        ], 'Customer impact retrieved.');
    }

    public function partnerImpact(): JsonResponse
    {
        $user = request()->user();
        $partner = $user->partner;

        if (! $partner) {
            return ApiResponse::error('Partner profile not found.', 404);
        }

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

        return ApiResponse::success([
            'food_rescued' => $foodRescued,
            'orders_completed' => $ordersCompleted,
            'revenue' => $revenue,
            'co2_saved_kg' => round($foodRescued * 2.5, 1),
            'avg_rating' => $avgRating ? round((float) $avgRating, 2) : 0,
        ], 'Partner impact retrieved.');
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function resolveLevel(int $portions): array
    {
        if ($portions >= 15) {
            return ['Pahlawan Lingkungan Bali', 30];
        }
        if ($portions >= 5) {
            return ['Pejuang Zero Waste', 15];
        }
        if ($portions >= 1) {
            return ['Penyelamat Pangan', 5];
        }

        return ['Pemula', 3];
    }
}
